<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    use HasFactory;

    protected $table = 'sms_logs';

    protected $fillable = [
        'recipient_phone',
        'recipient_type',
        'recipient_id',
        'stage',
        'reference_id',
        'message',
        'provider',
        'provider_message_id',
        'status',
        'cost',
        'currency',
        'error_message',
    ];

    protected $casts = [
        'cost' => 'decimal:4',
    ];
}
