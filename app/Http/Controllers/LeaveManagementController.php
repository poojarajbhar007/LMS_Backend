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

class LeaveManagementController extends Controller
{
    protected $leavePolicyService;

    
    public function __construct(LeavePolicyService $leavePolicyService)
    {
        $this->leavePolicyService = $leavePolicyService;
    }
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

    //reuesting for leave from admin by employee -

    public function requestLeave(Request $request)
{
    $user = Auth::user();

    $validated = $request->validate([
        'leave_type_id' => 'required|exists:leave_type,id',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
        'reason' => 'nullable|string'
    ]);

    $startDate = Carbon::parse($validated['start_date']);
    $endDate = Carbon::parse($validated['end_date']);
    $requestDate = now();

    $leaveType = LeaveType::findOrFail($validated['leave_type_id']);

    // ✅ Check if this leave falls under sandwich leave rule
    $isSandwich = $this->leavePolicyService->applySandwichPolicy(
    $leaveType->code,
    $startDate,
    now()
);
    // ✅ If sandwich policy applies, check if request is made at least 14 days in advance
    // ❌ If sandwich policy applies AND request is late, reject it
    if ($isSandwich) {
        return response()->json([
            'error' => 'Sandwich leave requires at least 14 days of advance notice. Please apply earlier.',
        ], 422);
    }

    // ✅ Always count only valid weekdays (excluding weekends & holidays)
    $dates = collect(CarbonPeriod::create($startDate, $endDate));

    $validLeaveDates = $dates->filter(function ($date) {
        return !$date->isWeekend() && !Holiday::whereDate('holiday_date', $date)->exists();
    });

    $leaveDaysToDeduct = $validLeaveDates->count();

    if ($leaveDaysToDeduct === 0) {
        return response()->json([
            'error' => 'Selected range includes only weekends or holidays. Please choose valid working days.',
        ], 422);
    }

    // ✅ Save the leave request
    $leave = LeaveRequest::create([
        'user_id' => $user->id,
        'leave_type_id' => $validated['leave_type_id'],
        'start_date' => $startDate,
        'end_date' => $endDate,
        'reason' => $validated['reason'] ?? null,
        'status' => 'pending',
    ]);

    return response()->json([
        'message' => 'Leave request submitted.',
        'leave' => $leave,
        'leave_days_counted' => $leaveDaysToDeduct,
        'sandwich_policy_applied' => false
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
