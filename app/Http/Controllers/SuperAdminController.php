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
    public function assignAdminRole($userId)
    {
        $authUser = Auth::user();

        // Only super-admins can assign admin roles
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

        if (!$user->hasRole('admin')) {
            $user->roles()->attach($adminRole->id);
        }

        return response()->json([
            'message' => 'Admin role assigned successfully.',
            'user' => $user->load('roles')
        ]);
    }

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
}
