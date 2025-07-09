<?php

namespace App\Http\Controllers;

use App\Models\Financial;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinancialController extends Controller
{
    /**
     * Store a new financial record for the user (admin or self).
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'aadhaar_number' => 'required|string|unique:financials,aadhaar_number',
            'pan_number' => 'required|string|unique:financials,pan_number',
            'account_holder_name' => 'required|string',
            'bank_name' => 'required|string',
            'account_number' => 'required|string|unique:financials,account_number',
            'ifsc_code' => 'required|string',
        ]);

        $financial = Financial::create([
            'user_id' => $request->user_id,
            'aadhaar_number' => $request->aadhaar_number,
            'pan_number' => $request->pan_number,
            'account_holder_name' => $request->account_holder_name,
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'ifsc_code' => $request->ifsc_code,
        ]);

        return response()->json(['message' => 'Financial details added successfully.', 'data' => $financial]);
    }

    /**
     * Update financial record for a user (admin or self).
     */
    public function update(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($request->user_id);
        $financial = $user->financial;

        if (!$financial) {
            return response()->json(['message' => 'No financial record found.'], 404);
        }

        $request->validate([
            'aadhaar_number' => 'required|string|unique:financials,aadhaar_number,' . $financial->id,
            'pan_number' => 'required|string|unique:financials,pan_number,' . $financial->id,
            'account_holder_name' => 'required|string',
            'bank_name' => 'required|string',
            'account_number' => 'required|string|unique:financials,account_number,' . $financial->id,
            'ifsc_code' => 'required|string',
        ]);

        $financial->update($request->only([
            'aadhaar_number',
            'pan_number',
            'account_holder_name',
            'bank_name',
            'account_number',
            'ifsc_code',
        ]));

        return response()->json(['message' => 'Financial details updated successfully.', 'data' => $financial]);
    }

    /**
     * Delete financial record for a user (admin or self).
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($request->user_id);
        $financial = $user->financial;

        if (!$financial) {
            return response()->json(['message' => 'No financial record found.'], 404);
        }

        $financial->delete();

        return response()->json(['message' => 'Financial record deleted successfully.']);
    }

    /**
     * Show financial record for a user (admin or self).
     */
    public function show(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::find($request->user_id);
        $financial = $user->financial;

        if (!$financial) {
            return response()->json(['message' => 'No financial record found.'], 404);
        }

        return response()->json([
            'message' => 'Financial record fetched successfully.',
            'data' => $financial
        ]);
    }
}
