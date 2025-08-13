<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leave_types';

    protected $fillable = [
        'name',
        'description',
        'is_paid',
        'entitlement_amount',
        'entitlement_unit',
        'entitlement_frequency',
        'code',
        'carry_forward',
        'notice_period_days',
        'is_active',
        'accrual_amount',
        'accrual_period',
        'min_service_months',
        'gender_eligibility',
        'carry_forward_limit',
        'encashment_allowed',
        'encashment_leave_days',
        'applicable_to', // This should be an array of applicable types
    ];

    // Optionally cast your columns
    protected $casts = [
        'applicable_to' => 'array',
        'is_paid' => 'boolean',
        'carry_forward' => 'boolean',
        'is_active' => 'boolean',
        'notice_period_days' => 'integer',
        'entitlement_amount' => 'integer',
        'accrual_amount' => 'float',
        'accrual_period' => 'integer',
        'min_service_months' => 'integer',
        'carry_forward_limit' => 'integer',
        'encashment_allowed' => 'boolean',
        'encashment_leave_days' => 'integer',
    ];

    // You might want relationship to LeavePolicy if needed in future
    // public function leavePolicies()
    // {
    //     return $this->belongsToMany(LeavePolicy::class, 'leave_policy_leave_type', 'leave_type_id', 'leave_policy_id');
    // }
}
