<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Financial extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'aadhaar_number',
        'pan_number',
        'account_holder_name',
        'bank_name',
        'account_number',
        'ifsc_code',
    ];

    // Relationship: Each financial record belongs to one user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
