<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    private const TIME_SLOTS = [
        '08:00', '09:00', '10:00', '11:00', '12:00',
        '13:00', '14:00', '15:00', '16:00', '17:00',
    ];

    /**
     * Store a user booking and redirect to the booking history receipt page.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_code' => ['nullable', 'string', 'regex:/^TRS-\d{3}$/'],
            'treatments' => ['required', 'array', 'min:1'],
            'treatments.*.id' => ['required', 'string', 'max:100'],
            'treatments.*.title' => ['required', 'string', 'max:150'],
            'treatments.*.price_amount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'treatments.*.duration' => ['required', 'string', 'max:50'],
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'visit_time' => ['required', Rule::in(self::TIME_SLOTS)],
            'notes' => ['required', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', Rule::in(array_keys(Booking::VOUCHERS))],
            'payment_type' => ['required', Rule::in(['dp', 'lunas'])],
            'payment_method' => ['required', Rule::in(['bri', 'qris'])],
        ]);

        $treatments = array_values(array_map(fn (array $item) => [
            'id' => $item['id'],
            'title' => $item['title'],
            'price_amount' => (int) $item['price_amount'],
            'duration' => $item['duration'],
        ], $validated['treatments']));

        $subtotal = array_sum(array_column($treatments, 'price_amount'));
        $voucherCode = $validated['voucher_code'] ?: null;
        $discountPercent = $voucherCode ? (Booking::VOUCHERS[$voucherCode] ?? 0) : 0;
        $discountAmount = (int) round(($subtotal * $discountPercent) / 100);
        $taxAmount = (int) round(($subtotal - $discountAmount) * 0.05);
        $totalAmount = max(0, $subtotal - $discountAmount + $taxAmount);

        $paidAmount = $validated['payment_type'] === 'dp'
            ? min(Booking::DP_MIN_AMOUNT, $totalAmount)
            : $totalAmount;
        $remainingAmount = max(0, $totalAmount - $paidAmount);

        $request->user()->bookings()->create([
            'booking_code' => $this->resolveUniqueCode($validated['booking_code'] ?? null),
            'treatments' => $treatments,
            'visit_date' => $validated['visit_date'],
            'visit_time' => $validated['visit_time'],
            'notes' => trim($validated['notes']),
            'voucher_code' => $voucherCode,
            'discount_percent' => $discountPercent,
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'payment_type' => $validated['payment_type'],
            'payment_method' => $validated['payment_method'],
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'status' => Booking::STATUS_PENDING,
        ]);

        return redirect()->route('user.riwayat')
            ->with('success', 'Pesanan berhasil dikirim! Menunggu verifikasi admin.');
    }

    /**
     * Show the authenticated user's booking receipt history page.
     */
    public function history(Request $request): Response
    {
        $rawBookings = $request->user()
            ->bookings()
            ->latest()
            ->get();

        $queuePositions = [];
        if ($rawBookings->isNotEmpty()) {
            $dates = $rawBookings->pluck('visit_date')->filter()->map->format('Y-m-d')->unique()->values();
            $slots = Booking::whereIn('visit_date', $dates)
                ->orderBy('id')
                ->get(['id', 'visit_date', 'visit_time'])
                ->groupBy(fn (Booking $item) => $item->visit_date?->format('Y-m-d').'|'.$item->visit_time);

            foreach ($slots as $group) {
                foreach ($group->values() as $idx => $item) {
                    $queuePositions[$item->id] = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                }
            }
        }

        $bookings = $rawBookings->map(fn (Booking $booking) => [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'queue_number' => $queuePositions[$booking->id] ?? '01',
            'status' => $booking->status,
            'treatments' => $booking->treatments,
            'visit_date' => $booking->visit_date?->format('Y-m-d'),
            'visit_time' => $booking->visit_time,
            'notes' => $booking->notes,
            'voucher_code' => $booking->voucher_code,
            'discount_percent' => $booking->discount_percent,
            'subtotal_amount' => $booking->subtotal_amount,
            'discount_amount' => $booking->discount_amount,
            'tax_amount' => $booking->tax_amount,
            'total_amount' => $booking->total_amount,
            'payment_type' => $booking->payment_type,
            'payment_method' => $booking->payment_method,
            'paid_amount' => $booking->paid_amount,
            'remaining_amount' => $booking->remaining_amount,
            'verified_at' => $booking->verified_at?->toIso8601String(),
            'created_at' => $booking->created_at?->toIso8601String(),
        ]);

        return Inertia::render('User/Riwayat', [
            'bookings' => $bookings,
        ]);
    }

    private function resolveUniqueCode(?string $preferred): string
    {
        if ($preferred && ! Booking::where('booking_code', $preferred)->exists()) {
            return $preferred;
        }

        do {
            $code = 'TRS-'.str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }
}

