<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Financial extends Model
{
    use HasFactory;

    // Make sure this is set correctly
    protected $table = 'financials';

    // CRITICAL: Make sure all fields are in fillable array
    protected $fillable = [
        'user_id',
        'aadhaar_number',
        'pan_number',
        'account_holder_name',
        'bank_name',
        'account_number',
        'ifsc_code',
    ];

    // Optional: Add casts if needed
    protected $casts = [
        'user_id' => 'integer',
    ];

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

