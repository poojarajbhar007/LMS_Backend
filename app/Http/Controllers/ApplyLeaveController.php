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
use Laravel\Sanctum\PersonalAccessToken;

class ApplyLeaveController extends Controller
{
    /**
     * Debug Authentication Status
     */
    public function debugAuth()
    {
        try {
            // Get the bearer token from request
            $token = request()->bearerToken();
            
            Log::info('=== AUTHENTICATION DEBUG START ===');
            Log::info('Request URL: ' . request()->fullUrl());
            Log::info('Request Method: ' . request()->method());
            Log::info('All Headers: ' . json_encode(request()->headers->all()));
            
            // Check if bearer token is present
            Log::info('Bearer Token Present: ' . ($token ? 'YES' : 'NO'));
            if ($token) {
                Log::info('Token (first 10 chars): ' . substr($token, 0, 10) . '...');
            }
            
            // Check Laravel's Auth status
            Log::info('Auth::check(): ' . (Auth::check() ? 'TRUE' : 'FALSE'));
            Log::info('Auth::id(): ' . (Auth::id() ?? 'NULL'));
            
            $user = Auth::user();
            if ($user) {
                Log::info('Auth::user() exists: TRUE');
                Log::info('User ID: ' . $user->id);
                Log::info('User Email: ' . $user->email);
                Log::info('User Name: ' . $user->name);
            } else {
                Log::info('Auth::user() exists: FALSE');
            }
            
            // Check Sanctum token if present
            $tokenData = null;
            if ($token) {
                $personalAccessToken = PersonalAccessToken::findToken($token);
                if ($personalAccessToken) {
                    $tokenData = [
                        'token_id' => $personalAccessToken->id,
                        'token_name' => $personalAccessToken->name,
                        'tokenable_type' => $personalAccessToken->tokenable_type,
                        'tokenable_id' => $personalAccessToken->tokenable_id,
                        'abilities' => $personalAccessToken->abilities,
                        'created_at' => $personalAccessToken->created_at,
                        'expires_at' => $personalAccessToken->expires_at,
                        'last_used_at' => $personalAccessToken->last_used_at
                    ];
                    Log::info('Sanctum Token Data: ' . json_encode($tokenData));
                } else {
                    Log::info('Sanctum Token: NOT FOUND IN DATABASE');
                }
            }
            
            Log::info('=== AUTHENTICATION DEBUG END ===');
            
            return response()->json([
                'debug_info' => [
                    'timestamp' => now()->toDateTimeString(),
                    'request_url' => request()->fullUrl(),
                    'request_method' => request()->method(),
                    'bearer_token_present' => $token ? true : false,
                    'token_preview' => $token ? substr($token, 0, 10) . '...' : null,
                    'auth_check' => Auth::check(),
                    'auth_id' => Auth::id(),
                    'auth_user_exists' => Auth::user() ? true : false,
                    'user_details' => $user ? [
                        'id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name
                    ] : null,
                    'sanctum_token_valid' => $tokenData ? true : false,
                    'sanctum_token_data' => $tokenData,
                    'authorization_header' => request()->header('Authorization'),
                    'middleware_applied' => 'Check route definition'
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Debug Auth Error: ' . $e->getMessage());
            Log::error('Stack Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'error' => 'Debug authentication failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's leave balances with full debugging
     */
    public function getLeaveBalance()
    {
        try {
            // Comprehensive debugging
            Log::info('=== GET LEAVE BALANCE DEBUG START ===');
            Log::info('Request Headers: ' . json_encode(request()->headers->all()));
            
            // Check authentication first
            if (!Auth::check()) {
                Log::warning('Authentication failed - Auth::check() returned false');
                
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'debug_info' => [
                        'auth_check' => Auth::check(),
                        'auth_id' => Auth::id(),
                        'bearer_token_present' => request()->bearerToken() ? true : false,
                        'authorization_header' => request()->header('Authorization')
                    ]
                ], 401);
            }
            
            $userId = Auth::id();
            $user = Auth::user();
            
            Log::info("Authenticated User ID: " . $userId);
            Log::info("User Type: " . gettype($userId));
            Log::info("User Email: " . ($user ? $user->email : 'N/A'));
            
            if (!$userId) {
                Log::error('Auth::check() passed but Auth::id() returned null');
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to identify user ID'
                ], 401);
            }

            // Check if user exists in users table
            $userExists = \App\Models\User::find($userId);
            Log::info("User exists in users table: " . ($userExists ? 'YES' : 'NO'));

            if (!$userExists) {
                Log::error("User ID {$userId} not found in users table");
                return response()->json([
                    'success' => false,
                    'message' => 'User record not found'
                ], 404);
            }

            // Raw count check for leave balances
            $rawCount = DB::table('leave_balances')->where('user_id', $userId)->count();
            Log::info("Raw count of leave_balances for user {$userId}: {$rawCount}");

            if ($rawCount === 0) {
                // Show what user IDs actually exist
                $existingIds = DB::table('leave_balances')->distinct()->pluck('user_id')->take(10);
                Log::info("Existing user IDs in leave_balances: " . $existingIds->toJson());
                
                return response()->json([
                    'success' => false,
                    'message' => 'No leave balance found for this user',
                    'debug_info' => [
                        'requested_user_id' => $userId,
                        'user_id_type' => gettype($userId),
                        'existing_user_ids_sample' => $existingIds,
                        'total_leave_balance_records' => DB::table('leave_balances')->count()
                    ]
                ]);
            }

            // Get leave balances with relationships
            $leaveBalances = LeaveBalance::with('leaveType:id,name,code')
                ->where('user_id', $userId)
                ->get();

            Log::info("LeaveBalance query returned {$leaveBalances->count()} records");

            $formattedBalances = $leaveBalances->map(function ($balance) {
                return [
                    'leave_type_id' => $balance->leave_type_id,
                    'leave_type_name' => $balance->leaveType->name ?? 'Unknown',
                    'leave_type_code' => $balance->leaveType->code ?? 'N/A',
                    'total_allocated' => $balance->total_allocated,
                    'used' => $balance->used,
                    'remaining' => $balance->remaining
                ];
            });

            Log::info('=== GET LEAVE BALANCE DEBUG END ===');

            return response()->json([
                'success' => true,
                'data' => $formattedBalances,
                'debug_info' => [
                    'user_id' => $userId,
                    'records_found' => $leaveBalances->count()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Error in getLeaveBalance: " . $e->getMessage());
            Log::error("Stack trace: " . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching leave balance',
                'error' => $e->getMessage(),
                'debug_info' => [
                    'auth_check' => Auth::check(),
                    'auth_id' => Auth::id()
                ]
            ], 500);
        }
    }

    /**
     * Apply for leave with authentication debugging
     */
    public function applyLeave(Request $request)
    {
        // Add authentication check at the beginning
        if (!Auth::check()) {
            Log::warning('Apply leave failed - User not authenticated');
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
                'debug_info' => [
                    'auth_check' => Auth::check(),
                    'bearer_token_present' => $request->bearerToken() ? true : false
                ]
            ], 401);
        }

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
            Log::info("Applying leave for user ID: " . $userId);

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
            Log::error("Apply leave error: " . $e->getMessage());
            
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
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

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
     * Get user's leave requests
     */
    public function getMyLeaveRequests()
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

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
