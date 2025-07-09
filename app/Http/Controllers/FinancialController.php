<?php

namespace App\Http\Controllers;

use App\Models\Financial;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class FinancialController extends Controller
{
    /**
     * Store a new financial record for the user (admin or self).
     */
    public function store(Request $request)
    {
        try {
            // Add logging to debug
            Log::info('Financial store request received', $request->all());
            
            $request->validate([
                'user_id' => 'required|exists:users,id',
                'aadhaar_number' => 'required|string|unique:financials,aadhaar_number',
                'pan_number' => 'required|string|unique:financials,pan_number',
                'account_holder_name' => 'required|string',
                'bank_name' => 'required|string',
                'account_number' => 'required|string|unique:financials,account_number',
                'ifsc_code' => 'required|string',
            ]);

            Log::info('Validation passed, creating financial record');

            $financial = Financial::create([
                'user_id' => $request->user_id,
                'aadhaar_number' => $request->aadhaar_number,
                'pan_number' => $request->pan_number,
                'account_holder_name' => $request->account_holder_name,
                'bank_name' => $request->bank_name,
                'account_number' => $request->account_number,
                'ifsc_code' => $request->ifsc_code,
            ]);

            Log::info('Financial record created', ['id' => $financial->id]);

            // Refresh the model to get the latest data
            $financial->refresh();

            return response()->json([
                'message' => 'Financial details added successfully.',
                'data' => $financial
            ], 201);

        } catch (Exception $e) {
            Log::error('Error creating financial record: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error creating financial record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update financial record for a user (admin or self).
     */
    public function update(Request $request)
    {
        try {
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

            $financial->refresh();

            return response()->json([
                'message' => 'Financial details updated successfully.',
                'data' => $financial
            ]);

        } catch (Exception $e) {
            Log::error('Error updating financial record: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error updating financial record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete financial record for a user (admin or self).
     */
    public function destroy(Request $request)
    {
        try {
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

        } catch (Exception $e) {
            Log::error('Error deleting financial record: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error deleting financial record',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show financial record for a user (admin or self).
     */
    public function show(Request $request)
    {
        try {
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

        } catch (Exception $e) {
            Log::error('Error fetching financial record: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error fetching financial record',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}