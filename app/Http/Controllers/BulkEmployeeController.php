<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Models\Role;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Imports\EmployeeImport;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\LeaveRequest;

class BulkEmployeeController extends Controller
{
    /**
     * Bulk create employees from CSV/Excel file
     */
    public function bulkCreateEmployees(Request $request)
    {
        $authUser = Auth::user();

        // Allow only super-admin or admin to create employees
        if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Validate file upload
        $fileValidator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt,xlsx|max:10240',
        ]);

        if ($fileValidator->fails()) {
            return response()->json([
                'error' => 'Invalid file format. Please upload CSV or Excel file (max 10MB).',
                'errors' => $fileValidator->errors()
            ], 422);
        }

        try {
            // Parse the file data
            $employees = $this->parseEmployeeFile($request->file('file'));
            
            if (empty($employees)) {
                return response()->json([
                    'error' => 'No valid employee data found in the file.',
                    'details' => 'The file appears to be empty or contains no readable data rows.'
                ], 422);
            }

            // Validate all employee data
            $validationResults = $this->validateEmployeesData($employees);
            
            if (!empty($validationResults['errors'])) {
                return response()->json([
                    'error' => 'Validation failed for some employees. Please fix the errors and try again.',
                    'validation_errors' => $validationResults['errors'],
                    'summary' => [
                        'total_rows' => count($employees),
                        'valid_count' => count($validationResults['valid']),
                        'error_count' => count($validationResults['errors'])
                    ]
                ], 422);
            }

            // Create employees in transaction
            $results = $this->createEmployeesInBatch($validationResults['valid']);

            $responseData = [
                'message' => 'Bulk employee creation completed.',
                'summary' => [
                    'total_processed' => count($employees),
                    'successful' => $results['successful'],
                    'failed' => $results['failed'],
                    'employees_created' => $results['employees']
                ]
            ];

            // Include errors if any failed during creation
            if ($results['failed'] > 0) {
                $responseData['creation_errors'] = $results['errors'];
                $responseData['message'] = 'Bulk employee creation completed with some failures.';
            }

            return response()->json($responseData, $results['failed'] > 0 ? 207 : 200); // 207 = Multi-Status

        } catch (\Exception $e) {
            \Log::error('Bulk employee creation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Failed to process bulk employee creation.',
                'message' => 'An unexpected error occurred while processing your request.',
                'details' => config('app.debug') ? $e->getMessage() : 'Please contact support if this persists.'
            ], 500);
        }
    }

    /**
     * Parse employee data from uploaded file
     */
    private function parseEmployeeFile($file)
    {
        $employees = [];
        $extension = $file->getClientOriginalExtension();

        try {
            if ($extension === 'csv') {
                $employees = $this->parseCsvFile($file);
            } else {
                $employees = $this->parseExcelFile($file);
            }
        } catch (\Exception $e) {
            throw new \Exception('Failed to parse file: ' . $e->getMessage());
        }

        return $employees;
    }

    /**
     * Parse Excel file manually
     */
    private function parseExcelFile($file)
    {
        $employees = [];
        
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            if (empty($rows)) {
                throw new \Exception('Excel file is empty or contains no readable data.');
            }
            
            // First row is headers
            $headers = array_shift($rows);
            
            if (empty($headers)) {
                throw new \Exception('Excel file is missing headers row.');
            }
            
            // Clean headers (remove extra spaces, convert to lowercase)
            $headers = array_map(function($header) {
                return trim(strtolower($header));
            }, $headers);
            
            // Convert each row to associative array
            foreach ($rows as $rowIndex => $row) {
                // Skip empty rows
                if (array_filter($row, function($cell) { return !is_null($cell) && $cell !== ''; })) {
                    if (count($row) >= count($headers)) {
                        // Take only the number of columns we have headers for
                        $row = array_slice($row, 0, count($headers));
                        $employees[] = array_combine($headers, $row);
                    } else {
                        \Log::warning("Row " . ($rowIndex + 2) . " has fewer columns than headers, skipping.");
                    }
                }
            }
            
        } catch (\Exception $e) {
            throw new \Exception('Failed to parse Excel file: ' . $e->getMessage());
        }
        
        return $employees;
    }

    /**
     * Parse CSV file manually
     */
    private function parseCsvFile($file)
    {
        $employees = [];
        
        try {
            $handle = fopen($file->getRealPath(), 'r');
            
            if ($handle === false) {
                throw new \Exception('Unable to open CSV file for reading.');
            }
            
            $headers = fgetcsv($handle);
            
            if ($headers === false || empty($headers)) {
                fclose($handle);
                throw new \Exception('CSV file is missing headers row.');
            }
            
            // Clean headers
            $headers = array_map(function($header) {
                return trim(strtolower($header));
            }, $headers);
            
            $rowNumber = 1; // Start from 1 since we already read headers
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                
                // Skip empty rows
                if (array_filter($row, function($cell) { return !is_null($cell) && $cell !== ''; })) {
                    if (count($row) === count($headers)) {
                        $employees[] = array_combine($headers, $row);
                    } else {
                        \Log::warning("CSV Row {$rowNumber} has " . count($row) . " columns but expected " . count($headers) . ", skipping.");
                    }
                }
            }
            
            fclose($handle);
            
        } catch (\Exception $e) {
            if (isset($handle) && $handle) {
                fclose($handle);
            }
            throw new \Exception('Failed to parse CSV file: ' . $e->getMessage());
        }

        return $employees;
    }

    /**
     * Validate all employee data
     */
    private function validateEmployeesData($employees)
    {
        $valid = [];
        $errors = [];
        $emailsInFile = []; // Track emails within the file for duplicate detection

        foreach ($employees as $index => $employeeData) {
            $rowNumber = $index + 2; // +2 because index starts at 0 and we skip header row
            
            try {
                // Check for duplicate emails within the file itself
                $email = strtolower(trim($employeeData['email'] ?? ''));
                if (!empty($email)) {
                    if (in_array($email, $emailsInFile)) {
                        throw new \Exception("Duplicate email '{$email}' found in the file at row {$rowNumber}.");
                    }
                    $emailsInFile[] = $email;
                }
                
                $validated = $this->validateSingleEmployee($employeeData, $rowNumber);
                if ($validated) {
                    $valid[] = $validated;
                }
            } catch (ValidationException $e) {
                $errors["row_{$rowNumber}"] = [
                    'row' => $rowNumber,
                    'email' => $employeeData['email'] ?? 'N/A',
                    'name' => $employeeData['name'] ?? 'N/A',
                    'errors' => $this->formatValidationErrors($e->errors())
                ];
            } catch (\Exception $e) {
                $errors["row_{$rowNumber}"] = [
                    'row' => $rowNumber,
                    'email' => $employeeData['email'] ?? 'N/A',
                    'name' => $employeeData['name'] ?? 'N/A',
                    'errors' => ['general' => [$e->getMessage()]]
                ];
            }
        }

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * Format validation errors for better readability
     */
    private function formatValidationErrors($errors)
    {
        $formatted = [];
        foreach ($errors as $field => $messages) {
            $formatted[$field] = array_map(function($message) use ($field) {
                // Make error messages more user-friendly
                if (str_contains($message, 'has already been taken')) {
                    return "The {$field} already exists in the system.";
                }
                if (str_contains($message, 'does not exist')) {
                    return "The {$field} does not exist in the system.";
                }
                return $message;
            }, $messages);
        }
        return $formatted;
    }

    /**
     * Validate single employee data
     */
    private function validateSingleEmployee($data, $rowNumber)
    {
        // Clean and prepare data, handle missing keys
        $expectedHeaders = [
            'name', 'email', 'type', 'designation', 'department', 
            'status', 'joining_date', 'phone_number', 'dob', 'gender', 
            'bloodgroup', 'address', 'work_location', 'assigning_manager'
        ];
        
        $cleanData = [];
        
        foreach ($expectedHeaders as $header) {
            $cleanData[$header] = isset($data[$header]) ? trim($data[$header]) : '';
        }
        
        // Enhanced validation rules
        $rules = [
            'name' => 'required|string|max:100|min:2',
            'email' => [
                'required',
                'email',
                'unique:users,email',
                'regex:/^[A-Za-z0-9._%+-]+@acelucid\.com$/i'
            ],
            'type' => 'required|in:full-time,part-time,contractor,intern',
            'designation' => 'required|string|max:100',
            'department' => 'required|string|max:100',
            'status' => 'required|in:active,inactive',
            'joining_date' => 'nullable|date|before_or_equal:today',
            'phone_number' => 'nullable|string|max:20|regex:/^[\+]?[0-9\-\(\)\s]+$/',
            'dob' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
            'bloodgroup' => 'nullable|string|max:5',
            'address' => 'nullable|string|max:500',
            'work_location' => 'nullable|string|max:100',
            'assigning_manager' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) use ($rowNumber) {
                    if ($value && trim($value) !== '') {
                        // First check if the employee_id exists in users table
                        $manager = User::where('employee_id', trim($value))->first();
                        
                        if (!$manager) {
                            $fail("The assigning manager with employee ID '{$value}' does not exist in the system.");
                            return;
                        }
                        
                        // Then check if the user has employee role
                        $hasEmployeeRole = $manager->roles()
                            ->where('name', 'employee')
                            ->exists();
                            
                        if (!$hasEmployeeRole) {
                            $fail("The user with employee ID '{$value}' is not an employee and cannot be assigned as a manager.");
                            return;
                        }
                        
                        // Optional: Check if manager is active
                        if ($manager->status !== 'active') {
                            $fail("The assigning manager with employee ID '{$value}' is not active.");
                            return;
                        }
                    }
                }
            ]
        ];

        // Custom error messages
        $messages = [
            'name.required' => 'Employee name is required.',
            'name.min' => 'Employee name must be at least 2 characters.',
            'email.required' => 'Email address is required.',
            'email.unique' => 'This email address already exists in the system.',
            'email.regex' => 'Email must be from @acelucid.com domain.',
            'type.required' => 'Employee type is required.',
            'type.in' => 'Employee type must be one of: full-time, part-time, contractor, intern.',
            'designation.required' => 'Designation is required.',
            'department.required' => 'Department is required.',
            'status.required' => 'Status is required.',
            'status.in' => 'Status must be either active or inactive.',
            'joining_date.date' => 'Joining date must be a valid date.',
            'joining_date.before_or_equal' => 'Joining date cannot be in the future.',
            'phone_number.regex' => 'Phone number format is invalid.',
            'dob.date' => 'Date of birth must be a valid date.',
            'dob.before' => 'Date of birth must be before today.',
            'gender.in' => 'Gender must be male, female, or other.',
        ];

        $validator = Validator::make($cleanData, $rules, $messages);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Additional business logic validations
        $this->performAdditionalValidations($cleanData, $rowNumber);

        return $cleanData;
    }

    /**
     * Perform additional business logic validations
     */
    private function performAdditionalValidations($data, $rowNumber)
    {
        // Check if joining date is reasonable (not too far in the past)
        if (!empty($data['joining_date'])) {
            $joiningDate = \Carbon\Carbon::parse($data['joining_date']);
            $tenYearsAgo = \Carbon\Carbon::now()->subYears(10);
            
            if ($joiningDate->lt($tenYearsAgo)) {
                throw new \Exception("Joining date seems too far in the past. Please verify the date.");
            }
        }

        // Validate age if DOB is provided
        if (!empty($data['dob'])) {
            $dob = \Carbon\Carbon::parse($data['dob']);
            $age = $dob->diffInYears(\Carbon\Carbon::now());
            
            if ($age < 16) {
                throw new \Exception("Employee must be at least 16 years old.");
            }
            
            if ($age > 80) {
                throw new \Exception("Please verify the date of birth - calculated age seems unusually high.");
            }
        }
    }

    /**
     * Create employees in batch with transaction
     */
    private function createEmployeesInBatch($validEmployees)
    {
        $successful = 0;
        $failed = 0;
        $createdEmployees = [];
        $errors = [];

        try {
            DB::transaction(function () use ($validEmployees, &$successful, &$failed, &$createdEmployees, &$errors) {
                foreach ($validEmployees as $employeeData) {
                    try {
                        // Double-check email uniqueness just before creation (race condition protection)
                        if (User::where('email', $employeeData['email'])->exists()) {
                            throw new \Exception("Email {$employeeData['email']} already exists in the system.");
                        }
                        
                        $employee = $this->createSingleEmployee($employeeData);
                        $createdEmployees[] = [
                            'id' => $employee->id,
                            'employee_id' => $employee->employee_id,
                            'name' => $employee->name,
                            'email' => $employee->email
                        ];
                        $successful++;
                    } catch (\Exception $e) {
                        $errors[] = [
                            'email' => $employeeData['email'] ?? 'N/A',
                            'name' => $employeeData['name'] ?? 'N/A',
                            'error' => $e->getMessage()
                        ];
                        $failed++;
                    }
                }
                
                // If too many failures, consider rolling back
                if ($failed > 0 && $failed >= $successful) {
                    throw new \Exception("Too many failures occurred during employee creation. Transaction rolled back.");
                }
            });
        } catch (\Exception $e) {
            // Log the transaction failure
            \Log::error('Bulk employee creation transaction failed: ' . $e->getMessage());
            
            // If it's our custom "too many failures" exception, re-throw it
            if (str_contains($e->getMessage(), 'Too many failures')) {
                throw $e;
            }
            
            // For other database transaction errors
            throw new \Exception('Database transaction failed: ' . $e->getMessage());
        }

        return [
            'successful' => $successful,
            'failed' => $failed,
            'employees' => $createdEmployees,
            'errors' => $errors
        ];
    }

    /**
     * Create a single employee (extracted from your original method)
     */
    private function createSingleEmployee($validated)
    {
        try {
            $prefixes = [
                'full-time' => 'AL',
                'intern' => 'INT',
                'contractor' => 'CT',
                'part-time' => 'PT',
            ];

            $prefix = $prefixes[$validated['type']];
            $employeeId = $this->generateUniqueEmployeeId($prefix, $validated['type']);

            if (!$employeeId) {
                throw new \Exception('Unable to generate unique employee ID. Please try again or contact support.');
            }

            $validated['employee_id'] = $employeeId;
            
            // Set default password if not provided
            if (!isset($validated['password'])) {
                $validated['password'] = bcrypt('Acelucid@123'); // Default password
            }
            
            $employee = User::create($validated);

            // Attach 'employee' role
            $role = Role::where('name', 'employee')->first();
            if (!$role) {
                throw new \Exception('Employee role not found in the system. Please contact administrator.');
            }
            
            $employee->roles()->attach($role->id);

            // Assign leave balances
            $this->assignLeaveBalances($employee);

            return $employee;
            
        } catch (\Illuminate\Database\QueryException $e) {
            // Handle specific database errors
            if ($e->errorInfo[1] == 1062) { // Duplicate entry error
                throw new \Exception('Duplicate data detected. Email or employee ID already exists.');
            }
            throw new \Exception('Database error occurred while creating employee: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique employee ID with better error handling
     */
    private function generateUniqueEmployeeId($prefix, $type)
    {
        $maxAttempts = 50; // Increased attempts
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            $attempt++;

            try {
                $lastEmployee = User::where('employee_id', 'LIKE', $prefix . '%')
                    ->where('type', $type)
                    ->whereNotNull('employee_id')
                    ->orderByRaw('CAST(SUBSTRING(employee_id, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                    ->lockForUpdate()
                    ->first();

                $nextNumber = 1;
                if ($lastEmployee && $lastEmployee->employee_id) {
                    $numericPart = substr($lastEmployee->employee_id, strlen($prefix));
                    if (is_numeric($numericPart)) {
                        $nextNumber = intval($numericPart) + 1;
                    }
                }

                $candidateId = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
                
                if (!User::where('employee_id', $candidateId)->exists()) {
                    return $candidateId;
                }
                
            } catch (\Exception $e) {
                \Log::warning("Error generating employee ID attempt {$attempt}: " . $e->getMessage());
                // Continue to next attempt
                continue;
            }
        }

        return null; // Failed to generate unique ID
    }

    /**
     * Assign leave balances to employee with error handling
     */
    private function assignLeaveBalances($employee)
    {
        try {
            $applicableType = str_replace('-', '_', $employee->type);
            $leaveTypes = LeaveType::where('is_active', true)->get();

            if ($leaveTypes->isEmpty()) {
                \Log::warning("No active leave types found for employee {$employee->employee_id}");
                return; // Don't fail employee creation if no leave types exist
            }

            foreach ($leaveTypes as $leaveType) {
                if ($leaveType->applicable_to === 'all' || $leaveType->applicable_to === $applicableType) {
                    LeaveBalance::create([
                        'user_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'total_allocated' => $leaveType->entitlement_amount ?? 0,
                        'used' => 0,
                        'remaining' => $leaveType->entitlement_amount ?? 0,
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::error("Failed to assign leave balances to employee {$employee->employee_id}: " . $e->getMessage());
            // Don't fail employee creation, just log the error
        }
    }

    /**
     * Download employee template
     */
    public function downloadTemplate()
    {
        try {
            // $authUser = Auth::user();
            // if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
            //     return response()->json(['error' => 'Unauthorized'], 403);
            // }

            $headers = [
                'name',
                'email',
                'type',
                'designation',
                'department',
                'status',
                'joining_date',
                'phone_number',
                'dob',
                'gender',
                'bloodgroup',
                'address',
                'work_location',
                'assigning_manager'
            ];

            $sampleData = [
                'John Doe',
                'john.doe@acelucid.com',
                'full-time',
                'Software Engineer',
                'Engineering',
                'active',
                '2024-01-15',
                '1234567890',
                '1990-05-15',
                'male',
                'O+',
                '123 Main St, City, State',
                'Remote',
                'AL014'
            ];

            $filename = 'employee_template.csv';
            
            $handle = fopen('php://output', 'w');
            
            if ($handle === false) {
                return response()->json(['error' => 'Unable to generate template file'], 500);
            }
            
            // Set headers for download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            
            // Write CSV headers and sample data
            fputcsv($handle, $headers);
            fputcsv($handle, $sampleData);
            
            fclose($handle);
            exit;
            
        } catch (\Exception $e) {
            \Log::error('Template download failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to generate template',
                'message' => 'Please try again or contact support'
            ], 500);
        }
    }
}