<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveRequest;
use Carbon\Carbon;

class PeopleOnLeaveController extends Controller
{
    /**
     * Get all employees currently on leave (pending or approved) from today onwards.
     */
    public function getPeopleOnLeave()
    {
        $today = Carbon::today()->toDateString();

        $leaveRequests = LeaveRequest::with(['user:id,name'])
            ->whereIn('status', ['pending', 'approved'])
            ->where('end_date', '>=', $today)
            ->orderBy('start_date')
            ->get();

        // Format the response
        $result = $leaveRequests->map(function ($leave) {
            return [
                'employee_id' => $leave->user->id,
                'employee_name' => $leave->user->name,
                'leave_start_date' => $leave->start_date->toDateString(),
                'leave_end_date' => $leave->end_date->toDateString(),
                'status' => $leave->status,
                'session_1' => $leave->session_1,
                'session_2' => $leave->session_2,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    
}