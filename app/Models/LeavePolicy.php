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
        'config',
    ];

    protected $casts = [
        'config' => 'array', // Laravel automatically decodes JSON into array
    ];

    /**
     * Relationship to LeaveType
     */
    public function leaveTypes()
    {
        return $this->hasMany(LeaveType::class, 'policy_id');
    }
}
