<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function createEmployee(Request $request)
    {
        $authUser = Auth::user();

        // ✅ Allow only super-admin or admin to create employees
        if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // ✅ Validate input with custom email domain validation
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
            ]);
        } catch (ValidationException $e) {
            // ✅ Check if email validation failed and provide custom error message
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
            
            // ✅ Return other validation errors as usual
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        // ✅ Additional check to ensure email domain (redundant but extra safety)
        if (!preg_match('/^[A-Za-z0-9._%+-]+@acelucid\.com$/i', $validated['email'])) {
            return response()->json([
                'error' => 'Invalid email domain. Only @acelucid.com email addresses are allowed.',
                'field' => 'email'
            ], 422);
        }

        // ✅ Generate employee ID based on type
        $prefixes = [
            'full-time' => 'AL',
            'intern' => 'INT',
            'contractor' => 'CT',
            'part-time' => 'PT',
        ];

        $prefix = $prefixes[$validated['type']];

        $lastEmployee = User::where('type', $validated['type'])
            ->whereNotNull('employee_id')
            ->orderBy('employee_id', 'desc')
            ->first();

        $nextNumber = 1;

        if ($lastEmployee) {
            $lastId = $lastEmployee->employee_id;
            $number = intval(preg_replace('/[^0-9]/', '', $lastId));
            $nextNumber = $number + 1;
        }

        $employeeId = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        $validated['employee_id'] = $employeeId;

        // ✅ Create user
        $employee = User::create($validated);

        // ✅ Attach 'employee' role
        $role = Role::where('name', 'employee')->first();
        if ($role) {
            $employee->roles()->attach($role->id);
        }

        return response()->json([
            'message' => 'Employee created successfully.',
            'employee' => $employee
        ]);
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
}