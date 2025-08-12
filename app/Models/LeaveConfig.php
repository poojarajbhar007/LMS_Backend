<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveConfig extends Model
{
    use HasFactory;

    protected $table = 'leave_configs';

    protected $fillable = [
        'key',
        'value',
    ];
}