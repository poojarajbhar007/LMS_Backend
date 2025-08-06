<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
class SuperAdminController extends Controller
{
    /**
     * Assign the 'admin' role to a given employee.
     */
    public function assignAdminRole(Request $request)
{
    $authUser = Auth::user();

    // Only super-admins can assign admin roles
    if (!$authUser->hasRole('super-admin')) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $validated = Validator::make($request->all(), [
        'user_ids' => 'required|array|min:1',
        'user_ids.*' => 'integer|exists:users,id',
    ]);

    if ($validated->fails()) {
        return response()->json(['errors' => $validated->errors()], 422);
    }

    $adminRole = Role::where('name', 'admin')->first();
    if (!$adminRole) {
        return response()->json(['error' => 'Admin role not found.'], 500);
    }

    $assignedUsers = [];
    $skippedUsers = [];

    foreach ($request->user_ids as $userId) {
        $user = User::find($userId);

        // Skip if not employee
        if (!$user || !$user->hasRole('employee')) {
            $skippedUsers[] = $userId;
            continue;
        }

        if (!$user->hasRole('admin')) {
            $user->roles()->attach($adminRole->id);
            $assignedUsers[] = $user->load('roles');
        }
    }

    return response()->json([
        'message' => 'Admin role assignment completed.',
        'assigned_users' => $assignedUsers,
        'skipped_users' => $skippedUsers
    ]);
}

    // public function assignAdminRole($userId)
    // {
    //     $authUser = Auth::user();

    //     // Only super-admins can assign admin roles
    //     if (!$authUser->hasRole('super-admin')) {
    //         return response()->json(['error' => 'Unauthorized'], 403);
    //     }

    //     $user = User::find($userId);

    //     if (!$user || !$user->hasRole('employee')) {
    //         return response()->json(['error' => 'Employee not found or invalid.'], 404);
    //     }

    //     $adminRole = Role::where('name', 'admin')->first();

    //     if (!$adminRole) {
    //         return response()->json(['error' => 'Admin role not found.'], 500);
    //     }

    //     if (!$user->hasRole('admin')) {
    //         $user->roles()->attach($adminRole->id);
    //     }

    //     return response()->json([
    //         'message' => 'Admin role assigned successfully.',
    //         'user' => $user->load('roles')
    //     ]);
    // }

    /**
     * Remove the 'admin' role from a given employee.
     */
    public function removeAdminRole($userId)
    {
        $authUser = Auth::user();

        // Only super-admins can remove admin roles
        if (!$authUser->hasRole('super-admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $user = User::find($userId);

        if (!$user || !$user->hasRole('employee')) {
            return response()->json(['error' => 'Employee not found or invalid.'], 404);
        }

        $adminRole = Role::where('name', 'admin')->first();

        if (!$adminRole) {
            return response()->json(['error' => 'Admin role not found.'], 500);
        }

        $user->roles()->detach($adminRole->id);

        return response()->json([
            'message' => 'Admin role removed successfully.',
            'user' => $user->load('roles')
        ]);
    }
     public function getEmployeesByRole(Request $request)
    {
        // $authUser = Auth::user();

        
        // if (!$authUser->hasRole('super-admin')) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }
        // Only super-admins can view this data

        // Optionally filter by role via query param: ?role=admin or ?role=employee
        $roleFilter = $request->query('role');
        $roles = ['admin', 'employee'];
        if ($roleFilter && in_array($roleFilter, $roles)) {
            $roles = [$roleFilter];
        }

        $users = User::whereHas('roles', function($q) use ($roles) {
                $q->whereIn('name', $roles);
            })
            ->with(['roles' => function($q) {
                $q->select('roles.id', 'name');
            }])
            ->get(['id', 'name', 'email', 'department']);

        // Format response to include only one role per user (if needed)
        $result = $users->map(function($user) {
            return [
                'name' => $user->name,
                'email' => $user->email,
                'department' => $user->department,
                'role' => $user->roles->pluck('name')->first() // assumes only one relevant role
            ];
        });

        return response()->json(['users' => $result]);
    }
}
