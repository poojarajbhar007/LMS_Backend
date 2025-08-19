<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeEmployee;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
            if ($value) {
                $manager =User::where('employee_id', $value)
                    ->whereHas('roles', function ($q) {
                        $q->where('name', 'employee');
                    })->first();
                if (!$manager) {
                    $fail('The assigning manager must be a valid employee.');
                }
            }
        },
        function ($attribute, $value, $fail) use ($request) {
            // Prevent assigning self as manager
            if ($value && isset($request['employee_id']) && $value === $request['employee_id']) {
                $fail('An employee cannot be their own manager.');
            }
        }
    ],
        ]);
    } catch (ValidationException $e) {
        if (isset($e->errors()['email'])) {
            foreach ($e->errors()['email'] as $error) {
                if (strpos($error, 'format') !== false || strpos($error, 'regex') !== false) {
                    return response()->json([
                        'error' => 'Invalid email domain. Only @acelucid.com email addresses are allowed.',
                        'field' => 'email'
                    ], 422);
                }
            }
        }

        return response()->json([
            'error' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    }

    if (!preg_match('/^[A-Za-z0-9._%+-]+@acelucid\.com$/i', $validated['email'])) {
        return response()->json([
            'error' => 'Invalid email domain. Only @acelucid.com email addresses are allowed.',
            'field' => 'email'
        ], 422);
    }

    try {
        $employee = DB::transaction(function () use ($validated) {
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

            while ($attempt < $maxAttempts && !$employeeId) {
                $attempt++;

                $lastEmployee = User::where('employee_id', 'LIKE', $prefix . '%')
                    ->where('type', $validated['type'])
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
                    $employeeId = $candidateId;
                }
            }

            if (!$employeeId) {
                throw new \Exception('Unable to generate unique employee ID after multiple attempts.');
            }

            $validated['employee_id'] = $employeeId;

            $employee = User::create($validated);

            // Attach 'employee' role
            $role = Role::where('name', 'employee')->first();
            if ($role) {
                $employee->roles()->attach($role->id);
            }

            // Assign leave balances based on applicable leave types
            $applicableType = str_replace('-', '_', $employee->type);
            $leaveTypes = \App\Models\LeaveType::where('is_active', true)->get();

            foreach ($leaveTypes as $leaveType) {
                $applicableArray = is_array($leaveType->applicable_to) 
                    ? $leaveType->applicable_to 
                    : json_decode($leaveType->applicable_to, true);

                if (in_array('all', $applicableArray) || in_array($applicableType, $applicableArray)) {
                    \App\Models\LeaveBalance::create([
                        'user_id'         => $employee->id,
                        'leave_type_id'   => $leaveType->id,
                        'total_allocated' => $leaveType->entitlement_amount,
                        'used'            => 0,
                        'remaining'       => $leaveType->entitlement_amount,
                    ]);
                }
            }


            return $employee;
        });

        try {
            Mail::send(new WelcomeEmployee($employee));
        } catch (\Exception $mailException) {
            // Log the email error but don't fail the user creation
            \Log::error('Failed to send welcome email to ' . $employee->email . ': ' . $mailException->getMessage());
        }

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
        // $authUser = Auth::user();

        // if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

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
            'assigning_manager' => [
        'nullable',
        'string',
        Rule::exists('users', 'employee_id'),
        function ($attribute, $value, $fail) {
            if ($value) {
                $manager = User::where('employee_id', $value)
                    ->whereHas('roles', function ($q) {
                        $q->where('name', 'employee');
                    })->first();
                if (!$manager) {
                    $fail('The assigning manager must be a valid employee.');
                }
            }
        },
        function ($attribute, $value, $fail) use ($request) {
            // Prevent assigning self as manager
            if ($value && isset($request['employee_id']) && $value === $request['employee_id']) {
                $fail('An employee cannot be their own manager.');
            }
        }
    ],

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
public function updateEmployeeStatus($id,$status)
{
    $authUser = Auth::user();
 
    if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
    $employee = User::find($id);
 
    if (!$employee || !$employee->hasRole('employee')) {
        return response()->json(['error' => 'Employee not found.'], 404);
    }
 
    $employee->status = (int)$status === 1 ? 'active' : 'inactive';
    $employee->save();
 
    return response()->json([
        'message' => 'Employee status updated successfully.',
        'data' => $employee
    ]);
}

//List all assigning managers
public function getAssigningManagers()
{
    // Get unique assigning_manager employee_ids that are not null
    $managerIds = User::whereNotNull('assigning_manager')
        ->distinct()
        ->pluck('assigning_manager');
     $managers = User::whereIn('employee_id', $managerIds)
        ->select('id', 'name', 'employee_id', 'email')
        ->get();

    return response()->json([
        'data' => $managers
    ]);
}

//profile picture upload

public function uploadProfilePicture(Request $request, $id)
{
    $authUser = Auth::user(); // logged-in user

    // Allow only super-admin or admin to upload profile pictures for employees
    if (!$authUser->hasAnyRole(['super-admin', 'admin'])) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    // Validate the request (no need for user_id since it's in the URL)
    $request->validate([
        'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
    ]);

    try {
        // Get the target user (employee) from URL parameter
        $targetUser = User::find($id);
        
        if (!$targetUser) {
            return response()->json(['error' => 'Employee not found'], 404);
        }
        
        // Verify that the target user is an employee
        if (!$targetUser->hasRole('employee')) {
            return response()->json(['error' => 'Target user is not an employee'], 400);
        }

        // Remove old profile picture if exists
        if ($targetUser->profile_picture) {
            $oldPath = str_replace(Storage::disk('s3')->url(''), '', $targetUser->profile_picture);
            if (Storage::disk('s3')->exists($oldPath)) {
                Storage::disk('s3')->delete($oldPath);
            }
        }

        // Generate new unique file name
        $file = $request->file('profile_picture');
        $filename = $targetUser->id . '_' . Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Define S3 path
        $path = "lms/profile_picture/{$targetUser->id}/" . $filename;

        // Upload to S3
        Storage::disk('s3')->put($path, file_get_contents($file), 'public');

        // Get full URL
        $url = Storage::disk('s3')->url($path);

        // Save to database
        $targetUser->profile_picture = $url;
        $targetUser->save();

        return response()->json([
            'message' => 'Profile picture updated successfully.',
            'employee' => [
                'id' => $targetUser->id,
                'name' => $targetUser->name,
                'employee_id' => $targetUser->employee_id,
                'profile_picture' => $url
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to upload profile picture',
            'details' => $e->getMessage()
        ], 500);
    }
}}