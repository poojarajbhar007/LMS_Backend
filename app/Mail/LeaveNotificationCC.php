<?php
// app/Mail/LeaveNotificationCC.php

namespace App\Mail;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveNotificationCC extends Mailable
{
    use Queueable, SerializesModels;

    public $leaveRequest;
    public $employee;
    public $leaveType;
    public $ccUser;
    public $companyName;

    /**
     * Create a new message instance.
     */
    public function __construct(LeaveRequest $leaveRequest, User $ccUser)
    {
        $this->leaveRequest = $leaveRequest;
        $this->leaveType = $leaveRequest->leaveType;
        $this->employee = $leaveRequest->user;
        $this->leaveType = $leaveRequest->leaveType;
        $this->ccUser = $ccUser;
        $this->companyName = config('app.name', 'Company');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $leaveTypeCode = $this->getLeaveTypeCode();
        return new Envelope(
            subject: "{$leaveTypeCode} Application from {$this->employee->name} ({$this->employee->employee_id})",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.leaveNotificationCC',
            with: [
                'leaveRequest' => $this->leaveRequest,
                'employee' => $this->employee,
                'leaveType' => $this->leaveType,
                'ccUser' => $this->ccUser,
                'companyName' => $this->companyName,
                'startDateFormatted' => $this->leaveRequest->start_date->format('F j, Y'),
                'endDateFormatted' => $this->leaveRequest->end_date->format('F j, Y'),
            ]
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}