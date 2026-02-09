<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailLoginOtp extends Model
{
    use HasFactory;

    protected $table = 'email_login_otp';
    protected $primaryKey = 'id';

    protected $fillable = [
        'emp_id',
        'email',
        'otp_type',
        'otp_hash',
        'expiry_time',
        'is_used',
        'used_at'
    ];

    protected $casts = [
        'expiry_time' => 'datetime',
        'used_at' => 'datetime',
        'is_used' => 'boolean'
    ];
}