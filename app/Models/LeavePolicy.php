<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeavePolicy extends Model
{
    use HasFactory;

    protected $table = 'leave_policies';

    protected $fillable = [
        'policy_name',
        'description',
        'config',
        'applicable_leave_types',
        'enabled',
    ];

    protected $casts = [
        'config' => 'array',                     // Automatically decode/encode JSON
        'applicable_leave_types' => 'array',     // Must be added for your use case
        'enabled' => 'boolean',
    ];

    /**
     * Relationship to LeaveType
     */
    public function leaveTypes()
    {
        return $this->hasMany(LeaveType::class, 'policy_id');
    }
}
