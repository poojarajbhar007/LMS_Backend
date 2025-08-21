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
use App\Mail\LeaveStatusUpdate;
use Illuminate\Support\Facades\Mail;

class LeaveManagementController extends Controller
{
    // Methods for Leave Policies-->CRUD
    public function createPolicy(Request $request)
    {
        $validated = $request->validate([
            'policy_name' => 'required|string|unique:leave_policies,policy_name',
            'description'=> 'nullable|string|max:500',
            'config' => 'required|array',
            'applicable_leave_types' => 'nullable|array', // Array of leave type codes
            'applicable_leave_types.*' => 'string|exists:leave_types,code', // Each must be valid leave type code
            'enabled' => 'boolean'
        ]);

        $policy = LeavePolicy::create([
            'policy_name' => $validated['policy_name'],
            'description' => $validated['description'] ?? null,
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
            'description'=> 'nullable|string|max:500',
            'config' => 'required|array',
            'applicable_leave_types' => 'required|array',
            'applicable_leave_types.*' => 'string|exists:leave_types,code',
            'enabled' => 'boolean'
        ]);

        $policy->update([
            'policy_name' => $validated['policy_name'],
            'description' => $validated['description'] ?? null,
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
            'entitlement_amount' => 'required|numeric|min:0',
            'entitlement_unit' => 'required|in:days,weeks',
            'entitlement_frequency' => 'required|in:monthly,annual,bi-annual,one-time',
            'code' => 'required|string|unique:leave_types,code',
            'carry_forward' => 'required|boolean',
            'notice_period_days' => 'required|integer|min:0',
            'is_active' => 'required|boolean',

            // Accrual & Eligibility
            'accrual_amount' => 'nullable|numeric|min:0',
            'accrual_period' => 'nullable|integer|min:0',
            'min_service_months' => 'nullable|integer|min:0',
            'gender_eligibility' => 'required|in:all,male,female',
            'applicable_to' => 'required|array',
            'applicable_to.*' => 'in:full_time,part_time,contractor,intern',

            // Carry Forward & Encashment
            'carry_forward_limit' => 'nullable|integer|min:0|required_if:carry_forward,true',
            'encashment_allowed' => 'required|boolean',
            'encashment_leave_days' => 'nullable|integer|min:0|required_if:encashment_allowed,true',
        ]);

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
            'entitlement_amount' => 'required|numeric|min:0',
            'entitlement_unit' => 'required|in:days,weeks',
            'entitlement_frequency' => 'required|in:monthly,annual,bi-annual,one-time',
            'code' => "required|string|unique:leave_types,code,$id",
            'carry_forward' => 'required|boolean',
            'notice_period_days' => 'required|integer|min:0',
            'is_active' => 'boolean',

            // Accrual & Eligibility
            'accrual_amount' => 'nullable|numeric|min:0',
            'accrual_period' => 'nullable|integer|min:0',
            'min_service_months' => 'nullable|integer|min:0',
            'gender_eligibility' => 'required|in:all,male,female',
            'applicable_to' => 'required|array',
            'applicable_to.*' => 'in:full_time,part_time,contractor,intern',

            // Carry Forward & Encashment
            'carry_forward_limit' => 'nullable|integer|min:0|required_if:carry_forward,true',
            'encashment_allowed' => 'required|boolean',
            'encashment_leave_days' => 'nullable|integer|min:0|required_if:encashment_allowed,true',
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
    public function getLeavesForManager()
    {
        $manager = Auth::user();

        // Get all users who report to this manager (using employee_id)
        $subordinates = User::where('assigning_manager', $manager->employee_id)->pluck('id');

        $leaves = LeaveRequest::with(['user:id,name', 'leaveType:id,name'])
            ->whereIn('user_id', $subordinates)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'requests' => $leaves
        ]);
    }


    public function updateLeaveStatus(Request $request, $id)
    {
        $manager = Auth::user();

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'manager_comment' => 'nullable|string'
        ]);

        $leave = LeaveRequest::findOrFail($id);

        // Check if the manager is authorized to update this
        if ($leave->user->assigning_manager != $manager->employee_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $leave->status = $request->status;
        if ($request->has('manager_comment')) {
            $leave->manager_comment = $request->manager_comment;
        }
        $leave->save();
        Mail::to($leave->user->email)->send(new LeaveStatusUpdate($leave));

        return response()->json([
            'message' => 'Leave status updated.',
            'leave' => $leave
        ]);
    }
}