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
        // $authUser = Auth::user();

        // // Allow only super-admin or admin to create employees
        // if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

        // Validate file upload
        $fileValidator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt,xlsx|max:10240', // Only CSV for now, 10MB max
        ]);

        if ($fileValidator->fails()) {
            return response()->json([
                'error' => 'Invalid file format. Please upload CSV file (max 10MB).',
                'errors' => $fileValidator->errors()
            ], 422);
        }

        try {
            // Parse the file data
            $employees = $this->parseEmployeeFile($request->file('file'));
            
            if (empty($employees)) {
                return response()->json([
                    'error' => 'No valid employee data found in the file.'
                ], 422);
            }

            // Validate all employee data
            $validationResults = $this->validateEmployeesData($employees);
            
            if (!empty($validationResults['errors'])) {
                return response()->json([
                    'error' => 'Validation failed for some employees',
                    'validation_errors' => $validationResults['errors'],
                    'valid_count' => count($validationResults['valid']),
                    'error_count' => count($validationResults['errors'])
                ], 422);
            }

            // Create employees in transaction
            $results = $this->createEmployeesInBatch($validationResults['valid']);

            return response()->json([
                'message' => 'Bulk employee creation completed.',
                'summary' => [
                    'total_processed' => count($employees),
                    'successful' => $results['successful'],
                    'failed' => $results['failed'],
                    'employees_created' => $results['employees']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to process bulk employee creation: ' . $e->getMessage()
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

    return $employees; // ✅ This was missing
}

    /**
     * Parse Excel file manually
     */
    private function parseExcelFile($file)
    {
        $employees = [];
        
        try {
            // Install PhpSpreadsheet if not already installed
            // composer require phpoffice/phpspreadsheet
            
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            
            if (empty($rows)) {
                return [];
            }
            
            // First row is headers
            $headers = array_shift($rows);
            
            // Convert each row to associative array
            foreach ($rows as $row) {
                // Skip empty rows
                if (array_filter($row)) {
                    if (count($row) >= count($headers)) {
                        // Take only the number of columns we have headers for
                        $row = array_slice($row, 0, count($headers));
                        $employees[] = array_combine($headers, $row);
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
        $handle = fopen($file->getRealPath(), 'r');
        
        if ($handle !== false) {
            $headers = fgetcsv($handle);
            
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) === count($headers)) {
                    $employees[] = array_combine($headers, $row);
                }
            }
            
            fclose($handle);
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

        foreach ($employees as $index => $employeeData) {
            $rowNumber = $index + 2; // +2 because index starts at 0 and we skip header row
            
            try {
                $validated = $this->validateSingleEmployee($employeeData, $rowNumber);
                if ($validated) {
                    $valid[] = $validated;
                }
            } catch (ValidationException $e) {
                $errors["row_{$rowNumber}"] = [
                    'row' => $rowNumber,
                    'data' => $employeeData,
                    'errors' => $e->errors()
                ];
            } catch (\Exception $e) {
                $errors["row_{$rowNumber}"] = [
                    'row' => $rowNumber,
                    'data' => $employeeData,
                    'errors' => ['general' => [$e->getMessage()]]
                ];
            }
        }

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * Validate single employee data
     */
    private function validateSingleEmployee($data, $rowNumber)
    {
        // Clean and prepare data, handle missing keys
        $expectedHeaders = EmployeeImport::getExpectedHeaders();
        $cleanData = [];
        
        foreach ($expectedHeaders as $header) {
            $cleanData[$header] = isset($data[$header]) ? trim($data[$header]) : '';
        }
        
        $rules = [
            'name' => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                'unique:users,email',
                'regex:/^[A-Za-z0-9._%+-]+@acelucid\.com$/i'
            ],
            'type' => 'required|in:full-time,part-time,contractor,intern',
            'designation' => 'required|string',
            'department' => 'required|string',
            'status' => 'required|in:active,inactive',
            'joining_date' => 'nullable|date',
            'phone_number' => 'nullable|string|max:20',
            'dob' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'bloodgroup' => 'nullable|string|max:5',
            'address' => 'nullable|string',
            'work_location' => 'nullable|string',
            'assigning_manager' => [
                'nullable',
                'string',
                Rule::exists('users', 'employee_id'),
                function ($attribute, $value, $fail) {
                    if ($value && trim($value) !== '') {
                        $manager = User::where('employee_id', $value)
                            ->whereHas('roles', function ($q) {
                                $q->where('name', 'employee');
                            })->first();
                        if (!$manager) {
                            $fail('The assigning manager must be a valid employee.');
                        }
                    }
                }
            ]
        ];

        $validator = Validator::make($cleanData, $rules);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Additional email domain validation
        if (!preg_match('/^[A-Za-z0-9._%+-]+@acelucid\.com$/i', $cleanData['email'])) {
            throw new \Exception('Invalid email domain. Only @acelucid.com email addresses are allowed.');
        }

        return $cleanData;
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

        DB::transaction(function () use ($validEmployees, &$successful, &$failed, &$createdEmployees, &$errors) {
            foreach ($validEmployees as $employeeData) {
                try {
                    $employee = $this->createSingleEmployee($employeeData);
                    $createdEmployees[] = $employee;
                    $successful++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'email' => $employeeData['email'],
                        'error' => $e->getMessage()
                    ];
                    $failed++;
                }
            }
        });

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
        $prefixes = [
            'full-time' => 'AL',
            'intern' => 'INT',
            'contractor' => 'CT',
            'part-time' => 'PT',
        ];

        $prefix = $prefixes[$validated['type']];
        $employeeId = $this->generateUniqueEmployeeId($prefix, $validated['type']);

        if (!$employeeId) {
            throw new \Exception('Unable to generate unique employee ID for ' . $validated['email']);
        }

        $validated['employee_id'] = $employeeId;
        $employee = User::create($validated);

        // Attach 'employee' role
        $role = Role::where('name', 'employee')->first();
        if ($role) {
            $employee->roles()->attach($role->id);
        }

        // Assign leave balances
        $this->assignLeaveBalances($employee);

        return $employee;
    }

    /**
     * Generate unique employee ID
     */
    private function generateUniqueEmployeeId($prefix, $type)
    {
        $maxAttempts = 10;
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            $attempt++;

            $lastEmployee = User::where('employee_id', 'LIKE', $prefix . '%')
                ->where('type', $type)
                ->whereNotNull('employee_id')
                ->orderByRaw('CAST(SUBSTRING(employee_id, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;
            if ($lastEmployee && $lastEmployee->employee_id) {
                $numericPart = substr($lastEmployee->employee_id, strlen($prefix));
                $nextNumber = intval($numericPart) + 1;
            }

            $candidateId = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            if (!User::where('employee_id', $candidateId)->exists()) {
                return $candidateId;
            }
        }

        return null;
    }

    /**
     * Assign leave balances to employee
     */
    private function assignLeaveBalances($employee)
    {
        $applicableType = str_replace('-', '_', $employee->type);
        $leaveTypes = LeaveType::where('is_active', true)->get();

        foreach ($leaveTypes as $leaveType) {
            if ($leaveType->applicable_to === 'all' || $leaveType->applicable_to === $applicableType) {
                LeaveBalance::create([
                    'user_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'total_allocated' => $leaveType->entitlement_amount,
                    'used' => 0,
                    'remaining' => $leaveType->entitlement_amount,
                ]);
            }
        }
    }

    /**
     * Download employee template
     */
    public function downloadTemplate()
    {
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
        
        // Set headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        // Write CSV headers and sample data
        fputcsv($handle, $headers);
        fputcsv($handle, $sampleData);
        
        fclose($handle);
        exit;
    }
}