<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'garage_id',
        'subscription_tier',
        'amount',
        'status',
        'fedapay_transaction_id',
        'fedapay_payment_token',
        'fedapay_response',
        'subscription_start_date',
        'subscription_end_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fedapay_response' => 'array',
        'subscription_start_date' => 'date',
        'subscription_end_date' => 'date',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    public function garage(): BelongsTo
    {
        return $this->belongsTo(Garage::class);
    }
}
