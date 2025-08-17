<?php


namespace App\Http\Controllers;


use App\Models\LeaveRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Mail\LeaveApplication;
use App\Mail\LeaveNotificationCC;
class ApplyLeaveController extends Controller
{
    /**
     * Apply for leave
     */
    // public function applyLeave(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'leave_type_id' => 'required|exists:leave_types,id',
    //         'start_date' => 'required|date|after_or_equal:today',
    //         'end_date' => 'required|date|after_or_equal:start_date',
    //         'reason' => 'required|string|max:500',
    //         'days_requested' => 'required|numeric|min:0.5',
    //         'document' => 'nullable|file|mimes:pdf|max:2048',
    //         'session_1' => ['nullable', Rule::in(['first_half', 'second_half'])],
    //         'session_2' => ['nullable', Rule::in(['first_half', 'second_half'])],
    //         'cc' => 'nullable|array',
    //         'cc.*' => 'exists:users,employee_id', 
    //         'assigning_manager' => 'nullable|exists:users,id', 
    //     ]);


    //     if ($validator->fails()) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Validation failed',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }


    //     try {
    //         DB::beginTransaction();


    //         $userId = Auth::id();
    //         $leaveTypeId = $request->leave_type_id;
    //         $startDate = Carbon::parse($request->start_date);
    //         $endDate = Carbon::parse($request->end_date);
    //         $leaveDays = $request->days_requested; // Use frontend value


    //         $leaveType = LeaveType::where('id', $leaveTypeId)
    //             ->where('is_active', true)
    //             ->first();


    //         if (!$leaveType) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Selected leave type is not available'
    //             ], 400);
    //         }


    //         $daysDifference = now()->diffInDays($startDate, false);

    //         // Don't allow past dates
    //         if ($daysDifference < 0) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Leave cannot be applied for past dates'
    //             ], 400);
    //         }
    //         // Check notice period (only if greater than 0)
    //         if ($leaveType->notice_period_days > 0 && $daysDifference < $leaveType->notice_period_days) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => "Leave must be applied at least {$leaveType->notice_period_days} days in advance"
    //             ], 400);
    //         }


    //         $leaveBalance = LeaveBalance::where('user_id', $userId)
    //             ->where('leave_type_id', $leaveTypeId)
    //             ->first();


    //         if (!$leaveBalance) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'No leave balance found for this leave type'
    //             ], 400);
    //         }


    //         if ($leaveBalance->remaining < $leaveDays) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => "Insufficient leave balance. Available: {$leaveBalance->remaining} days, Requested: {$leaveDays} days"
    //             ], 400);
    //         }


    //         $overlappingLeaves = LeaveRequest::where('user_id', $userId)
    //             ->where('status', '!=', 'rejected')
    //             ->where(function ($query) use ($startDate, $endDate) {
    //                 $query->whereBetween('start_date', [$startDate, $endDate])
    //                     ->orWhereBetween('end_date', [$startDate, $endDate])
    //                     ->orWhere(function ($q) use ($startDate, $endDate) {
    //                         $q->where('start_date', '<=', $startDate)
    //                           ->where('end_date', '>=', $endDate);
    //                     });
    //             })
    //             ->exists();


    //         if ($overlappingLeaves) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'You have overlapping leave requests for the selected dates'
    //             ], 400);
    //         }


    //         // Fetch assigning_manager from users table
    //         $user =User::find($userId);
    //         $assigningManager = $user->assigning_manager ?? null;


    //         $leaveRequest = LeaveRequest::create([
    //             'user_id' => $userId,
    //             'leave_type_id' => $leaveTypeId,
    //             'start_date' => $startDate,
    //             'end_date' => $endDate,
    //             'reason' => $request->reason,
    //             'status' => 'pending',
    //             'days_requested' => $leaveDays, // Use frontend value
    //             'session_1' => $request->session_1 ?? null,
    //             'session_2' => $request->session_2 ?? null,
    //             'cc' => $request->cc ? json_encode($request->cc) : null,
    //             'document' => $request->document ?? null,
    //             'assigning_manager' => $assigningManager, // Set automatically
    //         ]);


    //         $leaveBalance->deduct($leaveDays);


    //         DB::commit();


    //         $leaveRequest->load(['user:id,name,email', 'leaveType:id,name', 'assigningManager:id,employee_id,name,email']);


    //         if ($request->cc && is_array($request->cc)) {
    //             $ccEmails = User::whereIn('employee_id', $request->cc)->pluck('email')->toArray();

    //             foreach ($ccEmails as $email) {
    //                                             Mail::raw(
    //                             "Hi {$ccUser->name},\n\n" .
    //                             "{$user->name} will be on {$leaveRequest->leaveType->name} " .
    //                             "from {$startDate->format('F j, Y')} to {$endDate->format('F j, Y')}.\n\n" .
    //                             "Total days: {$leaveDays}\n" .
    //                             "Reason: {$request->reason}\n\n" .
    //                             "Best regards,\n" .
    //                             config('app.name') . " Leave Management System",
    //                             function ($message) use ($ccUser, $user, $leaveRequest) {
    //                                 $message->to($ccUser->email)
    //                                         ->subject("Team Member Leave Notification - {$user->name}");
    //                             }
    //                         );

    //             }
    //         }


    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Leave application submitted successfully',
    //             'data' => [
    //                 'leave_request' => $leaveRequest,
    //                 'days_requested' => $leaveDays,
    //                 'remaining_balance' => $leaveBalance->remaining
    //             ]
    //         ], 201);


    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to submit leave application',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    //new method to apply leave
    public function applyLeave(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
            'days_requested' => 'required|numeric|min:0.5',
            'document' => 'nullable|file|mimes:pdf|max:2048',
            'session_1' => ['nullable', Rule::in(['first_half', 'second_half'])],
            'session_2' => ['nullable', Rule::in(['first_half', 'second_half'])],
            'cc' => 'nullable|array',
            'cc.*' => 'exists:users,employee_id', 
            'assigning_manager' => 'nullable|exists:users,id', 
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
            $leaveDays = $request->days_requested; // Use frontend value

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

            // Don't allow past dates
            if ($daysDifference < 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Leave cannot be applied for past dates'
                ], 400);
            }
            
            // Check notice period (only if greater than 0)
            if ($leaveType->notice_period_days > 0 && $daysDifference < $leaveType->notice_period_days) {
                return response()->json([
                    'success' => false,
                    'message' => "Leave must be applied at least {$leaveType->notice_period_days} days in advance"
                ], 400);
            }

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

            // Fetch assigning_manager from users table
            $user = User::find($userId);
            $assigningManager = $user->assigning_manager ?? null;

            $leaveRequest = LeaveRequest::create([
                'user_id' => $userId,
                'leave_type_id' => $leaveTypeId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'reason' => $request->reason,
                'status' => 'pending',
                'days_requested' => $leaveDays, // Use frontend value
                'session_1' => $request->session_1 ?? null,
                'session_2' => $request->session_2 ?? null,
                'cc' => $request->cc ? json_encode($request->cc) : null,
                'document' => $request->document ?? null,
                'assigning_manager' => $assigningManager, // Set automatically
            ]);

            $leaveBalance->deduct($leaveDays);

            // Load necessary relationships for email
            $leaveRequest->load(['user:id,name,email,employee_id', 'leaveType:id,name', 'assigningManager:id,employee_id,name,email']);

            // Send email to manager using Mailable class
            if ($assigningManager) {
                $manager = User::find($assigningManager);
                if ($manager && $manager->email) {
                    try {
                        // Create review URL (adjust this to match your routing)
                        $reviewUrl = config('app.url') . '/admin/leave-requests/' . $leaveRequest->id . '/review';
                        
                        Mail::to($manager->email)->send(new LeaveApplication($leaveRequest, $manager, [], $reviewUrl));
                    } catch (\Exception $mailException) {
                        // Log the email error but don't fail the leave request
                        \Log::error('Failed to send leave application email to manager: ' . $mailException->getMessage());
                    }
                }
            }

            // Send CC emails using Mailable class
            if ($request->cc && is_array($request->cc)) {
                $ccUsers = User::whereIn('employee_id', $request->cc)->get();

                foreach ($ccUsers as $ccUser) {
                    if ($ccUser->email) {
                        try {
                            Mail::to($ccUser->email)->send(new LeaveNotificationCC($leaveRequest, $ccUser));
                        } catch (\Exception $mailException) {
                            // Log CC email errors but don't fail the request
                            \Log::error('Failed to send CC email to ' . $ccUser->email . ': ' . $mailException->getMessage());
                        }
                    }
                }
            }

            DB::commit();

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
    $userId = Auth::id();

  
    $leaveBalances = LeaveBalance::with('leaveType:id,name,code')
        ->where('user_id', $userId)
        ->get()
        ->map(function ($balance) {
            return [
                'leave_type_id' => $balance->leave_type_id,
                'leave_type_name' => $balance->leaveType->name,
                'leave_type_code' => $balance->leaveType->code,
                'total_allocated' => $balance->total_allocated,
                'used' => $balance->used,
                'remaining' => $balance->remaining
            ];
        });

    return response()->json([
        'success' => true,
        'data' => $leaveBalances
    ]);
}



    /**
     * Get user's leave requests
     */
    public function getMyLeaveRequests()
{
    $userId = Auth::id();

    $leaveRequests = LeaveRequest::with(['leaveType:id,name,code'])
        ->where('user_id', $userId)
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $leaveRequests
    ]);
}

}