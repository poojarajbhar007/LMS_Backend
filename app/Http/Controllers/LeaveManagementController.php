<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use App\Models\LeavePolicy;
use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use App\Models\Holiday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Services\LeavePolicyService;
use App\Services\LeaveBalanceService;

class LeaveManagementController extends Controller
{
    // Methods for Leave Policies-->CRUD
    public function createPolicy(Request $request)
    {
        $validated = $request->validate([
            'policy_name' => 'required|string|unique:leave_policies,policy_name',
            'config' => 'required|array',
            'applicable_leave_types' => 'required|array', // Array of leave type codes
            'applicable_leave_types.*' => 'string|exists:leave_type,code', // Each must be valid leave type code
            'enabled' => 'boolean'
        ]);

        $policy = LeavePolicy::create([
            'policy_name' => $validated['policy_name'],
            'config' => $validated['config'],
            'applicable_leave_types' => $validated['applicable_leave_types'],
            'enabled' => $validated['enabled'] ?? true
        ]);

        return response()->json(['message' => 'Policy created successfully', 'data' => $policy], 201);
    }
    //Get all Policies
    public function getPolicies()
    {
        $policies = LeavePolicy::all();

        return response()->json([
            'message' => 'Leave policies fetched successfully',
            'data' => $policies
        ]);
    }

    // Get a single Policy
    public function getPolicy($id)
    {
        $policy = LeavePolicy::findOrFail($id);

        return response()->json([
            'message' => 'Policy fetched successfully',
            'data' => $policy
        ]);
    }

    // Update Policy
    public function updatePolicy(Request $request, $id)
    {
        $policy = LeavePolicy::findOrFail($id);

        $validated = $request->validate([
            'policy_name' => "required|string|unique:leave_policies,policy_name,$id",
            'config' => 'required|array',
            'applicable_leave_types' => 'required|array',
            'applicable_leave_types.*' => 'string|exists:leave_types,code',
            'enabled' => 'boolean'
        ]);

        $policy->update([
            'policy_name' => $validated['policy_name'],
            'config' => $validated['config'],
            'applicable_leave_types' => $validated['applicable_leave_types'],
            'enabled' => $validated['enabled'] ?? $policy->enabled,
        ]);

        return response()->json([
            'message' => 'Policy updated successfully',
            'data' => $policy
        ]);
    }

    // Delete Policy (soft or hard delete depending on model)
    public function deletePolicy($id)
    {
        $policy = LeavePolicy::findOrFail($id);
        $policy->delete();

        return response()->json([
            'message' => 'Policy deleted successfully',
        ]);
    }

    //..........................................................
    // Methods for Leave Types --> CRUD
    public function createLeaveType(Request $request)
    {
    $validated = $request->validate([
        'name' => 'required|string|unique:leave_types,name',
        'description' => 'nullable|string',
        'is_paid' => 'required|boolean',
        'entitlement_amount' => 'required|integer|min:0',
        'entitlement_unit' => 'required|in:days,weeks',
        'entitlement_frequency' => 'required|in:annual,monthly,one_time',
        'code' => 'required|string|unique:leave_types,code',
        'carry_forward' => 'required|boolean',
        'notice_period_days' => 'required|integer|min:0',
        'applicable_to' => 'required|in:all,full_time,part_time,contractor,intern',
        'is_active' => 'boolean'
    ]);

    // Default is_active to true if not set
    if (!isset($validated['is_active'])) {
        $validated['is_active'] = true;
    }

    $leaveType = LeaveType::create($validated);

    return response()->json(['message' => 'Leave type created successfully', 'data' => $leaveType], 201);
  }

    public function getLeaveTypes()
    {
        $leaveTypes = LeaveType::all(); // Remove policy relationship since it's reversed now
        return response()->json([
            'message' => 'Leave types fetched successfully',
            'data' => $leaveTypes
        ]);
    }

    // Get a single Leave Type
    public function getLeaveType($id)
    {
        $leaveType = LeaveType::findOrFail($id);

        return response()->json([
            'message' => 'Leave type fetched successfully',
            'data' => $leaveType
        ]);
    }

    // Update Leave Type
    public function updateLeaveType(Request $request, $id)
    {
        $leaveType = LeaveType::findOrFail($id);

        $validated = $request->validate([
            'name' => "required|string|unique:leave_types,name,$id",
            'description' => 'nullable|string',
            'is_paid' => 'required|boolean',
            'entitlement_amount' => 'required|integer|min:0',
            'entitlement_unit' => 'required|in:days,weeks',
            'entitlement_frequency' => 'required|in:annual,monthly,one_time',
            'code' => "required|string|unique:leave_types,code,$id",
            'carry_forward' => 'required|boolean',
            'notice_period_days' => 'required|integer|min:0',
            'applicable_to' => 'required|in:all,full_time,part_time,contractor,intern',
            'is_active' => 'boolean'
        ]);

        $leaveType->update($validated);

        return response()->json([
            'message' => 'Leave type updated successfully',
            'data' => $leaveType
        ]);
    }

    // Delete Leave Type (soft delete)
    public function deleteLeaveType($id)
    {
        $leaveType = LeaveType::findOrFail($id);
        $leaveType->delete();

        return response()->json([
            'message' => 'Leave type deleted successfully',
        ]);
    }


    
    public function getPendingLeavesForManager()
    {
        $manager = Auth::user();

        // Users who report to this manager
        $subordinates = User::where('assigning_manager', $manager->id)->pluck('id');

        $leaves = LeaveRequest::with('user', 'leaveType')
            ->whereIn('user_id', $subordinates)
            ->where('status', 'pending')
            ->get();

        return response()->json([
            'pending_requests' => $leaves
        ]);
    }

    public function updateLeaveStatus(Request $request, $id)
    {
        $manager = Auth::user();

        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        $leave = LeaveRequest::findOrFail($id);

        // Check if the manager is authorized to update this
        if ($leave->user->assigning_manager !== $manager->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $leave->status = $request->status;
        $leave->save();

        return response()->json([
            'message' => 'Leave status updated.',
            'leave' => $leave
        ]);
    }
}