<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GoogleLoginController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = User::where('email', $googleUser->getEmail())->first();

        if (!$user) {
            return response()->json(['error' => 'User not registered. Contact admin.'], 403);
        }

        $user->update([
            'name' => $googleUser->getName(),
            'google_id' => $googleUser->getId(),
        ]);

        // Get roles with proper relationship loading
        $roles = $user->roles;

        // If no roles assigned
        if ($roles->isEmpty()) {
            return response()->json(['error' => 'No roles assigned. Contact admin.'], 403);
        }

        // Extract role names for easier handling
        $roleNames = $roles->pluck('name')->toArray();

        // If only one role, login directly
        if ($roles->count() === 1) {
            Auth::login($user);

            return response()->json([
                'token' => $user->createToken($roleNames[0] . '-token')->plainTextToken,
                'role' => $roleNames[0],
                'user' => $user,
                'status' => 'success'
            ]);
        }

        // If multiple roles, create secure session token
        $sessionToken = Str::random(60);
        $cacheKey = 'role_selection_' . $sessionToken;
        
        Cache::put($cacheKey, [
            'user_id' => $user->id,
            'email' => $user->email,
            'available_roles' => $roleNames, // Store just the names
            'roles_data' => $roles->toArray(), // Store full data if needed
            'created_at' => now(),
        ], now()->addMinutes(10));

        return response()->json([
            'available_roles' => $roles->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'display_name' => ucfirst($role->name) // Optional: for better UI display
                ];
            }),
            'session_token' => $sessionToken,
            'message' => 'Multiple roles found. Choose one to proceed.',
            'status' => 'role_selection_required'
        ]);
    }
}