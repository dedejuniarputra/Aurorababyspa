<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSchedule;
use App\Models\Treatment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /**
     * Show the booking page with real-time slot availability.
     */
    public function create(Request $request): Response
    {
        $schedule = BookingSchedule::current();

        return Inertia::render('User/Booking', [
            'treatmentId' => $request->query('treatment'),
            'treatments' => Treatment::activeCatalog(),
            'bookedSlots' => Booking::bookedSlotCounts(),
            'maxSlotsPerTime' => (int) $schedule->max_slots_per_time,
            'bookingSchedule' => $schedule->toFrontendArray(),
        ]);
    }

    /**
     * Return live booked slot counts for polling/refreshing step 3 schedules.
     */
    public function slots(): JsonResponse
    {
        $schedule = BookingSchedule::current();

        return response()->json([
            'bookedSlots' => Booking::bookedSlotCounts(),
            'maxSlotsPerTime' => (int) $schedule->max_slots_per_time,
            'bookingSchedule' => $schedule->toFrontendArray(),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Store a user booking and redirect to the booking history receipt page.
     */
    public function store(Request $request): RedirectResponse
    {
        $schedule = BookingSchedule::current();
        $visitDate = (string) $request->input('visit_date', '');
        $allowedSlots = $schedule->timeSlots($visitDate !== '' ? $visitDate : null);

        $validated = $request->validate([
            'booking_code' => ['nullable', 'string', 'regex:/^TRS-\d{3}$/'],
            'treatments' => ['required', 'array', 'min:1'],
            'treatments.*.id' => ['required', 'string', 'max:100'],
            'treatments.*.title' => ['required', 'string', 'max:150'],
            'treatments.*.price_amount' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'treatments.*.duration' => ['required', 'string', 'max:50'],
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'visit_time' => ['required', Rule::in($allowedSlots)],
            'notes' => ['required', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', Rule::in(array_keys(Booking::VOUCHERS))],
            'payment_type' => ['required', Rule::in(['dp', 'lunas'])],
            'payment_method' => ['required', Rule::in(['bri', 'qris'])],
        ], [
            'visit_time.in' => 'Slot jam kunjungan yang dipilih sedang tutup atau tidak tersedia.',
        ]);

        if ($schedule->isDateClosed((string) $validated['visit_date'])) {
            throw ValidationException::withMessages([
                'visit_date' => 'Tanggal kunjungan yang dipilih sedang libur / tutup. Silakan pilih tanggal lain.',
            ]);
        }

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

        $maxSlotsPerTime = max(1, (int) $schedule->max_slots_per_time);

        DB::transaction(function () use ($request, $validated, $treatments, $subtotal, $voucherCode, $discountPercent, $discountAmount, $taxAmount, $totalAmount, $paidAmount, $remainingAmount, $maxSlotsPerTime): void {
            $activeCount = Booking::query()
                ->whereDate('visit_date', $validated['visit_date'])
                ->where('visit_time', $validated['visit_time'])
                ->where('status', '!=', Booking::STATUS_CANCELLED)
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $maxSlotsPerTime) {
                throw ValidationException::withMessages([
                    'visit_time' => 'Slot jam kunjungan yang dipilih sudah penuh. Silakan pilih jam lain.',
                ]);
            }

            $request->user()->bookings()->create([
                'booking_code' => Booking::generateUniqueCode($validated['booking_code'] ?? null),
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
        });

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
}

