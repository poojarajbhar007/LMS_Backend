<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RoleSelectionController extends Controller
{
    public function loginWithRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string',
        ]);

        $user = User::find($request->user_id);

        if (!in_array($request->role, $user->roles ?? [])) {
            return response()->json(['error' => 'Invalid role selected.'], 403);
        }

        Auth::login($user);
        $token = $user->createToken($request->role . '-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'role' => $request->role,
            'user' => $user,
        ]);
    }
}
