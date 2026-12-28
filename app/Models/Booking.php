<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const DP_MIN_AMOUNT = 50_000;

    // shortcut: static promo table until voucher management ships
    public const VOUCHERS = [
        'AURORA10' => 10,
        'BABY15' => 15,
        'MOM5' => 5,
    ];

    protected $fillable = [
        'user_id',
        'booking_code',
        'treatments',
        'visit_date',
        'visit_time',
        'notes',
        'voucher_code',
        'discount_percent',
        'subtotal_amount',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'payment_type',
        'payment_method',
        'paid_amount',
        'remaining_amount',
        'status',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'treatments' => 'array',
            'visit_date' => 'date:Y-m-d',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

