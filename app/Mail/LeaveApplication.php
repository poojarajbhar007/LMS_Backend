<?php
namespace App\Mail;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveApplication extends Mailable
{
    use Queueable, SerializesModels;

    public $leaveRequest;
    public $employee;
    public $leaveType;
    public $reviewUrl;
    public $companyName;
    public $manager;
    public $ccUsers;

    /**
     * Create a new message instance.
     */
    public function __construct(LeaveRequest $leaveRequest, User $manager = null, array $ccUsers = [], $reviewUrl = null)
    {
        $this->leaveRequest = $leaveRequest;
        $this->employee = $leaveRequest->user;
        $this->leaveType = $leaveRequest->leaveType;
        $this->manager = $manager;
        $this->ccUsers = $ccUsers;
        $this->reviewUrl = $reviewUrl ?? config('app.url') . '/leave-requests/' . $leaveRequest->id . '/review';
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
            view: 'emails.leaveApplication',
            with: [
                'leaveRequest' => $this->leaveRequest,
                'employee' => $this->employee,
                'leaveType' => $this->leaveType,
                'leaveTypeCode' => $this->getLeaveTypeCode(),
                'leaveTypeName' => $this->getLeaveTypeName(),
                'reviewUrl' => $this->reviewUrl,
                'companyName' => $this->companyName,
                'startDateFormatted' => $this->getFormattedStartDate(),
                'endDateFormatted' => $this->getFormattedEndDate(),
                'detailsTitle' => $this->getDetailsTitle(),
            ]
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        $attachments = [];
        
        if ($this->leaveRequest->document) {
            $attachments[] = $this->leaveRequest->document;
        }
        
        return $attachments;
    }

    /**
     * Get leave type code based on leave type name
     */
    private function getLeaveTypeCode(): string
    {
        $leaveTypeMappings = [
            'Work From Home' => 'WFH',
            'Sick Leave' => 'SL',
            'Annual Leave' => 'AL',
            'Emergency Leave' => 'EL',
            'Maternity Leave' => 'ML',
            'Paternity Leave' => 'PL',
            'Personal Leave' => 'PL',
            'Casual Leave' => 'CL',
            'Compensatory Leave' => 'COMP',
        ];

        return $leaveTypeMappings[$this->leaveType->name] ?? strtoupper(substr($this->leaveType->name, 0, 2));
    }

    /**
     * Get formatted leave type name
     */
    private function getLeaveTypeName(): string
    {
        return $this->leaveType->name;
    }

    /**
     * Get details title based on leave type
     */
    private function getDetailsTitle(): string
    {
        $leaveTypeCode = $this->getLeaveTypeCode();
        return $leaveTypeCode . ' Details';
    }

    /**
     * Get formatted start date with half-day info
     */
    private function getFormattedStartDate(): string
    {
        $startDate = $this->leaveRequest->start_date->format('l, F j, Y');
        
        if ($this->leaveRequest->session_1) {
            $period = $this->leaveRequest->session_1 === 'first_half' ? 'Morning' : 'Evening';
            $startDate .= " (Half Day – {$period})";
        }
        
        return $startDate;
    }

    /**
     * Get formatted end date with half-day info
     */
    private function getFormattedEndDate(): string
    {
        $endDate = $this->leaveRequest->end_date->format('l, F j, Y');
        
        if ($this->leaveRequest->session_2) {
            $period = $this->leaveRequest->session_2 === 'first_half' ? 'Morning' : 'Evening';
            $endDate .= " (Half Day – {$period})";
        }
        
        return $endDate;
    }
}