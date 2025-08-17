<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'leave_type_id',
        'status',
        'reason',
        'days_requested',
        'session_1',
        'session_2',
        'start_date',
        'end_date',
        'cc',
        'document',
        'manager_comment',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'days_requested' => 'decimal:2'
    ];

    // Relationship with user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function assigningManager()
{
    return $this->belongsTo(User::class, 'assigning_manager', 'employee_id');
}

    // Relationship with leave type
    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
}