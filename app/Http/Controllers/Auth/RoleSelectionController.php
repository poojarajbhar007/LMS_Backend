<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class RoleSelectionController extends Controller
{
    public function loginWithRole(Request $request)
    {
        $request->validate([
            'session_token' => 'required|string',
            'role' => 'required|string', // This should be the role name (e.g., "admin")
        ]);

        $cacheKey = 'role_selection_' . $request->session_token;
        $sessionData = Cache::get($cacheKey);

        if (!$sessionData) {
            return response()->json([
                'error' => 'Session expired or invalid. Please login again.'
            ], 400);
        }

        $user = User::find($sessionData['user_id']);

        if (!$user) {
            Cache::forget($cacheKey);
            return response()->json(['error' => 'User not found.'], 404);
        }

        // Check if the selected role is in the available roles from session
        if (!in_array($request->role, $sessionData['available_roles'])) {
            return response()->json(['error' => 'Invalid role selected.'], 403);
        }

        // Double-check against current user roles (get fresh role names)
        $currentRoleNames = $user->roles->pluck('name')->toArray();
        if (!in_array($request->role, $currentRoleNames)) {
            Cache::forget($cacheKey);
            return response()->json(['error' => 'Role no longer available.'], 403);
        }

        // Complete login
        Auth::login($user);
        $token = $user->createToken($request->role . '-token')->plainTextToken;

        // Clean up the session
        Cache::forget($cacheKey);

        return response()->json([
            'token' => $token,
            'role' => $request->role,
            'user' => $user,
            'status' => 'success'
        ]);
    }

    public function cancelRoleSelection(Request $request)
    {
        $request->validate([
            'session_token' => 'required|string'
        ]);

        $cacheKey = 'role_selection_' . $request->session_token;
        Cache::forget($cacheKey);

        return response()->json([
            'message' => 'Role selection cancelled.',
            'status' => 'cancelled'
        ]);
    }
}