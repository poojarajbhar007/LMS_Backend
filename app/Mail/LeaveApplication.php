<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;

class LeaveApplication extends Mailable
{
    use Queueable, SerializesModels;

    public $leaveRequest;
    public $manager;
    public $reviewUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(LeaveRequest $leaveRequest, User $manager)
    {
        $this->leaveRequest = $leaveRequest;
        $this->manager      = $manager;

        // Generate review URL here
        $this->reviewUrl = "https://front-lms.acelucid.com/employee-dashboard/team-leave/pending/{$leaveRequest->id}";
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $employee = $this->leaveRequest->user;

        // Format dates
        $startDateFormatted = Carbon::parse($this->leaveRequest->start_date)->format('F j, Y');
        $endDateFormatted = Carbon::parse($this->leaveRequest->end_date)->format('F j, Y');

        // Subject format: "{LeaveType} Application from {Employee Name} ({EmployeeID})"
        $subject = "{$this->leaveRequest->leaveType->name} Application from {$employee->name} ({$employee->employee_id})";

        return $this->subject($subject)
            ->view('emails.leaveApplication')
            ->with([
                'employee' => $employee,
                'recipientName' => $this->manager->name,
                'startDateFormatted' => $startDateFormatted,
                'endDateFormatted' => $endDateFormatted,
                'companyName' => config('app.name', 'Your Company'),
            ]);
    }
}