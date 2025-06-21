<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RoleSelectionController extends Controller
{
    public function loginWithRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string'
        ]);

        $user = User::find($request->user_id);

        if (!in_array($request->role, $user->roles ?? [])) {
            return response()->json(['error' => 'Unauthorized role'], 403);
        }

        // Login the user manually and generate token
        auth()->login($user);

        return response()->json([
            'message' => 'Logged in as ' . $request->role,
            'role' => $request->role,
            'token' => $user->createToken("{$request->role}-token")->plainTextToken,
        ]);
    }
}
