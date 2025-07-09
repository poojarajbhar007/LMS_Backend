<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function createEmployee(Request $request)
    {
        $authUser = Auth::user();

        // Allow only super-admin or admin to create employees
        if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Validate input with custom email domain validation
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:100',
                'email' => [
                    'required',
                    'email',
                    'unique:users,email',
                    'regex:/^[A-Za-z0-9._%+-]+@acelucid\.com$/i' // ✅ enforce @acelucid.com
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
                'assigning_manager' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            // Check if email validation failed and provide custom error message
            if (isset($e->errors()['email'])) {
                $emailErrors = $e->errors()['email'];
                
                // Check if it's specifically the regex validation that failed
                foreach ($emailErrors as $error) {
                    if (strpos($error, 'format') !== false || strpos($error, 'regex') !== false) {
                        return response()->json([
                            'error' => 'Invalid email domain. Only @acelucid.com email addresses are allowed.',
                            'field' => 'email'
                        ], 422);
                    }
                }
            }
            
            // Return other validation errors as usual
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        // Additional check to ensure email domain (redundant but extra safety)
        if (!preg_match('/^[A-Za-z0-9._%+-]+@acelucid\.com$/i', $validated['email'])) {
            return response()->json([
                'error' => 'Invalid email domain. Only @acelucid.com email addresses are allowed.',
                'field' => 'email'
            ], 422);
        }

        // Use database transaction to ensure atomicity
        try {
            $employee = DB::transaction(function () use ($validated) {
                // Generate unique employee ID based on type with retry mechanism
                $prefixes = [
                    'full-time' => 'AL',
                    'intern' => 'INT',
                    'contractor' => 'CT',
                    'part-time' => 'PT',
                ];

                $prefix = $prefixes[$validated['type']];
                $employeeId = null;
                $maxAttempts = 10;
                $attempt = 0;

                // Use database transaction to prevent race conditions
                while ($attempt < $maxAttempts && !$employeeId) {
                    $attempt++;
                    
                    // Get the highest number for this employee type using a more reliable method
                    $lastEmployee = User::where('employee_id', 'LIKE', $prefix . '%')
                        ->where('type', $validated['type'])
                        ->whereNotNull('employee_id')
                        ->orderByRaw('CAST(SUBSTRING(employee_id, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                        ->lockForUpdate() // Lock to prevent concurrent access
                        ->first();

                    $nextNumber = 1;

                    if ($lastEmployee && $lastEmployee->employee_id) {
                        // Extract numeric part more reliably
                        $numericPart = substr($lastEmployee->employee_id, strlen($prefix));
                        $nextNumber = intval($numericPart) + 1;
                    }

                    $candidateId = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

                    // Check if this ID already exists (double-check)
                    $existingUser = User::where('employee_id', $candidateId)->first();
                    
                    if (!$existingUser) {
                        $employeeId = $candidateId;
                    } else {
                        // If ID exists, increment and try again
                        $nextNumber++;
                    }
                }

                if (!$employeeId) {
                    throw new \Exception('Unable to generate unique employee ID after multiple attempts.');
                }

                $validated['employee_id'] = $employeeId;

                // Create user
                $employee = User::create($validated);

                // Attach 'employee' role
                $role = Role::where('name', 'employee')->first();
                if ($role) {
                    $employee->roles()->attach($role->id);
                }

                return $employee;
            });

            return response()->json([
                'message' => 'Employee created successfully.',
                'employee' => $employee
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create employee: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getEmployees()
    {
        $authUser = Auth::user();

        if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $employees = User::whereHas('roles', function ($query) {
            $query->where('name', 'employee');
        })->get();

        return response()->json([
            'employees' => $employees
        ]);
    }
    /**
 * Update an employee's details.
 */
public function updateEmployee(Request $request, $id)
{
    $authUser = Auth::user();

    if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $employee = User::find($id);

    if (!$employee || !$employee->hasRole('employee')) {
        return response()->json(['error' => 'Employee not found.'], 404);
    }

    try {
        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'email' => [
                'nullable',
                'email',
                'regex:/^[A-Za-z0-9._%+-]+@acelucid\.com$/i',
                'unique:users,email,' . $employee->id,
            ],
            'type' => 'nullable|in:full-time,part-time,contractor,intern',
            'designation' => 'nullable|string',
            'department' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            'joining_date' => 'nullable|date',
            'phone_number' => 'nullable|string|max:20',
            'dob' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'bloodgroup' => 'nullable|string|max:5',
            'address' => 'nullable|string',
            'work_location' => 'nullable|string',
            'assigning_manager'=> 'nullable|string',
        ]);
    } catch (ValidationException $e) {
        return response()->json([
            'error' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    }

    $employee->update($validated);

    return response()->json([
        'message' => 'Employee updated successfully.',
        'employee' => $employee
    ]);
}

/**
 * Delete an employee.
 */
public function deleteEmployee($id)
{
    $authUser = Auth::user();

    if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $employee = User::find($id);

    if (!$employee || !$employee->hasRole('employee')) {
        return response()->json(['error' => 'Employee not found.'], 404);
    }

    $employee->delete();

    return response()->json([
        'message' => 'Employee deleted successfully.'
    ]);
}
//get a employee data sperately 
public function getEmployeeByEmployeeId($employeeId)
{
    $employee = User::where('employee_id', $employeeId)->first();
 
    if (!$employee) {
        return response()->json(['error' => 'Employee not found.'], 404);
    }
 
    return response()->json([
        'message' => 'Employee retrieved successfully.',
        'employee' => $employee
    ]);

}
}