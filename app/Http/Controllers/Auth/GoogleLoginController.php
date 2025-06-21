<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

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

    $roles = $user->roles ?? [];

    // 👉 If only one role, login directly
    if (count($roles) === 1) {
        Auth::login($user);

        return response()->json([
            'token' => $user->createToken($roles[0] . '-token')->plainTextToken,
            'role' => $roles[0],
            'user' => $user,
        ]);
    }

    // 👉 If multiple roles, ask frontend to select
    return response()->json([
        'available_roles' => $roles,
        'user_id' => $user->id,
        'message' => 'Multiple roles found. Choose one to proceed.',
    ]);
}
}
