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

    $assignedNames = [];
    $skippedNames = [];
    $alreadyAdminNames = [];

    foreach ($request->user_ids as $userId) {
        $user = User::find($userId);

        // Skip if not employee
        if (!$user || !$user->hasRole('employee')) {
            $skippedNames[] = $user ? $user->name : "ID:$userId";
            continue;
        }

        if ($user->hasRole('admin')) {
            $alreadyAdminNames[] = $user->name;
            continue;
        }

        $user->roles()->attach($adminRole->id);
        $assignedNames[] = $user->name;
    }

    $message = '';
    if ($assignedNames) {
        $message .= 'Admin role is assigned to ' . implode(', ', $assignedNames) . '. ';
    }
    if ($alreadyAdminNames) {
        $message .= implode(', ', $alreadyAdminNames) . ' already have admin role. ';
    }
    if ($skippedNames) {
        $message .= 'Unable to assign admin role to: ' . implode(', ', $skippedNames) . '. Please try again.';
    }

    return response()->json([
        'message' => trim($message)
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
            return response()->json(['message' => "Unable to remove admin role from: " . ($user ? $user->name : "ID:$userId") . ". Please try again."]);
        }

        $adminRole = Role::where('name', 'admin')->first();

        if (!$adminRole) {
            return response()->json(['message' => 'Admin role not found.'], 500);
        }

        $user->roles()->detach($adminRole->id);

        return response()->json([
            'message' => 'Admin role removed from ' . $user->name . '.'
        ]);
    }
     public function getEmployeesByRole(Request $request)
    {
        $authUser = Auth::user();

        // Only super-admins can view this data
        if (!$authUser->hasRole('super-admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $roleFilter = $request->query('role');
        $roles = ['admin', 'employee'];

        if ($roleFilter === 'employee') {
            // Only users who have ONLY the employee role (not admin or super-admin)
            $users = User::whereHas('roles', function($q) {
                    $q->where('name', 'employee');
                })
                ->whereDoesntHave('roles', function($q) {
                    $q->whereIn('name', ['admin', 'super-admin']);
                })
                ->with(['roles' => function($q) {
                    $q->select('roles.id', 'name');
                }])
                ->get(['id', 'name', 'email', 'department']);
        } elseif ($roleFilter === 'admin') {
            // Users who have admin role
            $users = User::whereHas('roles', function($q) {
                    $q->where('name', 'admin');
                })
                ->with(['roles' => function($q) {
                    $q->select('roles.id', 'name');
                }])
                ->get(['id', 'name', 'email', 'department']);
        } else {
            // All users with admin or employee role
            $users = User::whereHas('roles', function($q) use ($roles) {
                    $q->whereIn('name', $roles);
                })
                ->with(['roles' => function($q) {
                    $q->select('roles.id', 'name');
                }])
                ->get(['id', 'name', 'email', 'department']);
        }

        $result = $users->map(function($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'department' => $user->department,
                'role' => $user->roles->pluck('name')->first()
            ];
        });

        return response()->json(['users' => $result]);
    }
}
