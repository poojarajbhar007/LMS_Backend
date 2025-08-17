<?php

namespace App\Mail;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LeaveStatusUpdate extends Mailable
{
    use Queueable, SerializesModels;

    public $leave;
    public $employee;

    /**
     * Create a new message instance.
     */
    public function __construct(LeaveRequest $leave)
    {
        $this->leave = $leave;
        $this->employee = $leave->user; // ensure relation exists
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("Leave {$this->leave->status} - {$this->leave->leaveType->name} Request")
                    ->markdown('emails.leave_status_update');
    }
}
