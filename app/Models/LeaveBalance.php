<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{   
    protected $attributes = [
    'used' => 0,
    'remaining' => 0,
];
    protected $fillable = [
        'user_id',
        'leave_type_id',
        'total_allocated',
        'used',
        'remaining'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
    public function deduct($days)
{
    if ($this->remaining < $days) {
        throw new \Exception("Insufficient leave balance");
    }

    $this->used += $days;
    $this->remaining -= $days;
    $this->save();
}

public function restore($days)
{
    $this->used = max(0, $this->used - $days);
    $this->remaining += $days;
    $this->save();
}

}
