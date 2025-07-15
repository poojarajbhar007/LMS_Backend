<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory;

    protected $table = 'leave_type'; 

    protected $fillable = [
        'leave_type_name',
        'max_days_per_year',
        'accrual_logic',
        'carry_forward',
        'notice_period_days',
        'type',
        'code',
        'policy_id',
    ];

    protected $casts = [
        'carry_forward' => 'boolean',
    ];

    /**
     * Relationship to LeavePolicy
     */
    public function policy()
    {
        return $this->belongsTo(LeavePolicy::class, 'policy_id');
    }
}

