<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_CANCELLED = 'cancelled';

    public const DP_MIN_AMOUNT = 50_000;

    public const MAX_SLOTS_PER_TIME = 2;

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

    /**
     * Count active (non-cancelled) bookings grouped by "YYYY-MM-DD|HH:MM".
     *
     * @return array<string, int>
     */
    public static function bookedSlotCounts(): array
    {
        return static::query()
            ->where('status', '!=', self::STATUS_CANCELLED)
            ->whereDate('visit_date', '>=', today()->toDateString())
            ->get(['visit_date', 'visit_time'])
            ->reduce(function (array $counts, self $booking): array {
                $date = $booking->visit_date?->format('Y-m-d');
                $time = substr((string) $booking->visit_time, 0, 5);
                if ($date && $time !== '') {
                    $key = "{$date}|{$time}";
                    $counts[$key] = ($counts[$key] ?? 0) + 1;
                }

                return $counts;
            }, []);
    }

    public static function generateUniqueCode(?string $preferred = null): string
    {
        if ($preferred && ! static::where('booking_code', $preferred)->exists()) {
            return $preferred;
        }

        do {
            $code = 'TRS-'.str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
        } while (static::where('booking_code', $code)->exists());

        return $code;
    }
}

