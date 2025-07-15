<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use App\Models\LeavePolicy;
use Illuminate\Http\Request;

class LeaveManagementController extends Controller
{
    // Create a Leave Policy
    public function createPolicy(Request $request)
    {
        $validated = $request->validate([
            'policy_name' => 'required|string|unique:leave_policies,policy_name',
            'config' => 'required|array',
        ]);

        $policy = LeavePolicy::create([
            'policy_name' => $validated['policy_name'],
            'config' => $validated['config'],
        ]);

        return response()->json(['message' => 'Policy created successfully', 'data' => $policy], 201);
    }

    // Create a Leave Type and assign policy
    public function createLeaveType(Request $request)
    {
        $validated = $request->validate([
            'leave_type_name' => 'required|string',
            'max_days_per_year' => 'required|integer',
            'accrual_logic' => 'required|in:monthly,yearly,manual',
            'carry_forward' => 'required|boolean',
            'notice_period_days' => 'required|integer|min:0',
            'type' => 'required|in:full-time,part-time,contractor,intern',
            'code' => 'required|string|unique:leave_type,code',
            'policy_id' => 'nullable|exists:leave_policies,id',
        ]);

        $leaveType = LeaveType::create($validated);

        return response()->json(['message' => 'Leave type created successfully', 'data' => $leaveType], 201);
    }
    public function getPolicies()
    {
        $policies = LeavePolicy::all();
        return response()->json([
            'message' => 'Leave policies fetched successfully',
            'data' => $policies
        ]);
    }

    /**
     * GET /leave-types
     * Return all leave types with their associated policy (if any).
     */
    public function getLeaveTypes()
    {
        $leaveTypes = LeaveType::with('policy')->get();
        return response()->json([
            'message' => 'Leave types fetched successfully',
            'data' => $leaveTypes
        ]);
    }
    
}
