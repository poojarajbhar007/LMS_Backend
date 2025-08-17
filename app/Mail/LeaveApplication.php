<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\LeaveRequest;
use App\Models\User;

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
        $this->reviewUrl = url("/leave-review/{$leaveRequest->id}");
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $employee = $this->leaveRequest->user;

        // Subject format: "{LeaveType} Application from {Employee Name} ({EmployeeID})"
        $subject = "{$this->leaveRequest->leave_type} Application from {$employee->name} ({$employee->employee_id})";

        return $this->subject($subject)
            ->view('emails.leaveApplication');
    }
}
