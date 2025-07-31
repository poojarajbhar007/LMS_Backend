<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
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

        Auth::login($user);

        $userName = urlencode($user->name);

        if (count($roleNames) === 1) {
            // ✅ Single role — redirect to dashboard
            $role = $roleNames[0];
            $token = $user->createToken($role . '-token')->plainTextToken;

            return redirect()->away(
                'https://front-lms.acelucid.com/dashboard' .
                '?token=' . $token .
                '&role=' . $role .
                '&user=' . $userName
            );
        } else {
            // 👥 Multiple roles — redirect to choose-role with roles + token in URL
            $token = $user->createToken('multi-role-token')->plainTextToken;
            $rolesParam = urlencode(json_encode($roleNames));

            return redirect()->away(
                'https://front-lms.acelucid.com/choose-role' .
                '?token=' . $token .
                '&user=' . $userName .
                '&roles=' . $rolesParam
            );
        }
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->away('https://front-lms.acelucid.com/login');
    }
}
