<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaystackTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'staffing_request_id',
        'user_id',
        'reference',
        'access_code',
        'amount',
        'currency',
        'channel',
        'status',
        'customer_email',
        'customer_phone',
        'paystack_transaction_id',
        'paid_at',
        'metadata',
        'raw_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'metadata' => 'array',
        'raw_response' => 'array',
    ];

    public function staffingRequest(): BelongsTo
    {
        return $this->belongsTo(StaffingRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }
}
