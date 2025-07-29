<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ApplyLeaveController extends Controller
{
    /**
     * Apply for leave
     */
    public function applyLeave(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $userId = Auth::id();
            $leaveTypeId = $request->leave_type_id;
            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);

            $leaveType = LeaveType::where('id', $leaveTypeId)
                ->where('is_active', true)
                ->first();

            if (!$leaveType) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected leave type is not available'
                ], 400);
            }

            $daysDifference = now()->diffInDays($startDate, false);
            if ($daysDifference < $leaveType->notice_period_days) {
                return response()->json([
                    'success' => false,
                    'message' => "Leave must be applied at least {$leaveType->notice_period_days} days in advance"
                ], 400);
            }

            $leaveDays = $this->calculateLeaveDays($startDate, $endDate);

            $leaveBalance = LeaveBalance::where('user_id', $userId)
                ->where('leave_type_id', $leaveTypeId)
                ->first();

            if (!$leaveBalance) {
                return response()->json([
                    'success' => false,
                    'message' => 'No leave balance found for this leave type'
                ], 400);
            }

            if ($leaveBalance->remaining < $leaveDays) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient leave balance. Available: {$leaveBalance->remaining} days, Requested: {$leaveDays} days"
                ], 400);
            }

            $overlappingLeaves = LeaveRequest::where('user_id', $userId)
                ->where('status', '!=', 'rejected')
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('start_date', [$startDate, $endDate])
                        ->orWhereBetween('end_date', [$startDate, $endDate])
                        ->orWhere(function ($q) use ($startDate, $endDate) {
                            $q->where('start_date', '<=', $startDate)
                              ->where('end_date', '>=', $endDate);
                        });
                })
                ->exists();

            if ($overlappingLeaves) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have overlapping leave requests for the selected dates'
                ], 400);
            }

            $leaveRequest = LeaveRequest::create([
                'user_id' => $userId,
                'leave_type_id' => $leaveTypeId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'reason' => $request->reason,
                'status' => 'pending',
                'days_requested' => $leaveDays,
            ]);

            // Deduct leave balance using model method
            $leaveBalance->deduct($leaveDays);

            DB::commit();

            $leaveRequest->load(['user:id,name,email', 'leaveType:id,name']);

            return response()->json([
                'success' => true,
                'message' => 'Leave application submitted successfully',
                'data' => [
                    'leave_request' => $leaveRequest,
                    'days_requested' => $leaveDays,
                    'remaining_balance' => $leaveBalance->remaining
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit leave application',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a pending leave request
     */
    public function cancelLeaveRequest($id)
    {
        $userId = Auth::id();

        $leaveRequest = LeaveRequest::where('id', $id)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->first();

        if (!$leaveRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Leave request not found or cannot be cancelled'
            ], 404);
        }

        DB::beginTransaction();

        try {
            $leaveRequest->update(['status' => 'cancelled']);

            // Restore leave balance using model method
            $balance = LeaveBalance::where('user_id', $userId)
                ->where('leave_type_id', $leaveRequest->leave_type_id)
                ->first();

            if ($balance) {
                $balance->restore($leaveRequest->days_requested);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Leave request cancelled successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's leave balances
     */
    public function getLeaveBalance()
{
    try {
        $userId = Auth::id();
        
        // Comprehensive debugging
        Log::info("=== Leave Balance Debug Info ===");
        Log::info("Authenticated User ID: " . ($userId ?? 'NULL'));
        Log::info("User ID Type: " . gettype($userId));
        
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        // Check if user exists
        $userExists = \App\Models\User::find($userId);
        Log::info("User exists in users table: " . ($userExists ? 'YES' : 'NO'));

        // Raw count check
        $rawCount = DB::table('leave_balances')->where('user_id', $userId)->count();
        Log::info("Raw count of leave_balances for user {$userId}: {$rawCount}");

        if ($rawCount === 0) {
            // Show what user IDs actually exist
            $existingIds = DB::table('leave_balances')->distinct()->pluck('user_id')->take(10);
            
            return response()->json([
                'success' => false,
                'message' => 'No leave balance found for this user',
                'debug_info' => [
                    'requested_user_id' => $userId,
                    'existing_user_ids_sample' => $existingIds,
                    'total_leave_balance_records' => DB::table('leave_balances')->count()
                ]
            ]);
        }

        // Your existing query
        $leaveBalances = LeaveBalance::with('leaveType:id,name,code')
            ->where('user_id', $userId)
            ->get()
            ->map(function ($balance) {
                return [
                    'leave_type_id' => $balance->leave_type_id,
                    'leave_type_name' => $balance->leaveType->name ?? 'Unknown',
                    'leave_type_code' => $balance->leaveType->code ?? 'N/A',
                    'total_allocated' => $balance->total_allocated,
                    'used' => $balance->used,
                    'remaining' => $balance->remaining
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $leaveBalances
        ]);

    } catch (\Exception $e) {
        Log::error("Error in getLeaveBalance: " . $e->getMessage());
        Log::error("Stack trace: " . $e->getTraceAsString());
        
        return response()->json([
            'success' => false,
            'message' => 'An error occurred while fetching leave balance',
            'error' => $e->getMessage()
        ], 500);
    }
}



    /**
     * Get user's leave requests
     */
    public function getMyLeaveRequests()
{
    $userId = Auth::id();

    // ✅ CORRECT - use 'leaveType' (singular)
    $leaveRequests = LeaveRequest::with(['leaveType:id,name,code'])
        ->where('user_id', $userId)
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $leaveRequests
    ]);
}


    /**
     * Calculate leave days (excluding weekends)
     */
    private function calculateLeaveDays($startDate, $endDate)
    {
        $days = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            if (!in_array($current->dayOfWeek, [0, 6])) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }
}
