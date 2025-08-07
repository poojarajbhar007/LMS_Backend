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
            return redirect()->away('https://front-lms.acelucid.com/login?error=not_registered&message=' . urlencode('User not registered - contact admin'));
        }

        $user->update([
            'name' => $googleUser->getName(),
            'google_id' => $googleUser->getId(),
        ]);

        $roles = $user->roles;

        if ($roles->isEmpty()) {
            return redirect()->away('https://front-lms.acelucid.com/login?error=404&message=' . urlencode('User not found - contact admin'));
        }

        $roleNames = $roles->pluck('name')->toArray();

        if ($roles->count() === 1) {
            Auth::login($user);

            $role = $roleNames[0];
            $token = $user->createToken($role . '-token')->plainTextToken;
            $userName = urlencode($user->name);

            // Redirect based on role
            if ($role === 'employee') {
                return redirect()->away(
                    'https://front-lms.acelucid.com/employee-dashboard' .
                    '?token=' . $token .
                    '&role=' . $role .
                    '&roles=' . urlencode(json_encode($roleNames)) .
                    '&user=' . $userName
                );
            } else {
                // Default to admin dashboard for other roles
                return redirect()->away(
                    'https://front-lms.acelucid.com/dashboard' .
                    '?token=' . $token .
                    '&role=' . $role .
                    '&roles=' . urlencode(json_encode($roleNames)) .
                    '&user=' . $userName
                );
            }
        }
        
        // 👥 Multiple roles — redirect to role selection page
        $sessionToken = Str::random(60);
        $cacheKey = 'role_selection_' . $sessionToken;

        Cache::put($cacheKey, [
            'user_id' => $user->id,
            'email' => $user->email,
            'available_roles' => $roleNames,
            'roles_data' => $roles->toArray(),
            'name' => $user->name,
            'created_at' => now(),
        ], now()->addMinutes(10));

        return redirect()->away(
            'https://front-lms.acelucid.com/choose-role' .
            '?session_token=' . $sessionToken .
            '&roles=' . urlencode(json_encode($roleNames)).'&user=' . urlencode($user->name)
        );
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->away('https://front-lms.acelucid.com/login');
    }
}