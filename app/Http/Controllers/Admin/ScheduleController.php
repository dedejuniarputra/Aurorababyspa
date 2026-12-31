<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSchedule;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function __invoke(): Response
    {
        $schedule = BookingSchedule::current();

        $customers = User::query()
            ->where('role', User::ROLE_USER)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'child_name'])
            ->map(fn (User $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone ?? '-',
                'child_name' => $customer->child_name ?? '-',
            ])
            ->values();

        $upcomingBookings = Booking::query()
            ->with('user:id,name,email,phone,child_name,child_birth_date,child_gender')
            ->where('status', Booking::STATUS_VERIFIED)
            ->whereDate('visit_date', '>=', today()->toDateString())
            ->orderBy('visit_date')
            ->orderBy('visit_time')
            ->orderBy('id')
            ->get()
            ->map(function (Booking $booking): array {
                $titles = collect($booking->treatments ?? [])->pluck('title')->filter()->values()->all();

                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'visit_date' => $booking->visit_date?->format('Y-m-d'),
                    'visit_time' => substr((string) $booking->visit_time, 0, 5),
                    'customer_name' => $booking->user?->name ?? 'Pelanggan',
                    'email' => $booking->user?->email ?? '-',
                    'phone' => $booking->user?->phone ?? '-',
                    'child_name' => $booking->user?->child_name,
                    'child_birth_date' => $booking->user?->child_birth_date?->format('Y-m-d'),
                    'child_gender' => $booking->user?->child_gender,
                    'treatment_label' => count($titles) > 0 ? implode(', ', $titles) : 'Treatment Spa',
                    'status' => $booking->status,
                    'created_at' => $booking->created_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('SuperAdmin/KelolaJadwal', [
            'bookingSchedule' => $schedule->toFrontendArray(),
            'bookedSlots' => Booking::bookedSlotCounts(),
            'customers' => $customers,
            'treatments' => Treatment::activeCatalog(),
            'upcomingBookings' => $upcomingBookings,
        ]);
    }

    /**
     * Update operational hours, disabled break hours, date overrides, and slot capacity per hour.
     */
    public function updateSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'start_hour' => ['required', 'integer', 'min:6', 'max:21'],
            'end_hour' => ['required', 'integer', 'gte:start_hour', 'max:22'],
            'disabled_hours' => ['nullable', 'array'],
            'disabled_hours.*' => ['integer', 'min:6', 'max:22'],
            'date_overrides' => ['nullable', 'array'],
            'date_overrides.*.closed' => ['nullable', 'boolean'],
            'date_overrides.*.disabled_hours' => ['nullable', 'array'],
            'date_overrides.*.disabled_hours.*' => ['integer', 'min:6', 'max:22'],
            'max_slots_per_time' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'end_hour.gte' => 'Jam tutup harus sama atau lebih besar dari jam buka.',
            'max_slots_per_time.min' => 'Minimal harus tersedia 1 slot per jam.',
        ]);

        $startHour = (int) $validated['start_hour'];
        $endHour = (int) $validated['end_hour'];
        $disabled = array_values(array_unique(array_filter(
            array_map('intval', $validated['disabled_hours'] ?? []),
            static fn (int $hour): bool => $hour >= $startHour && $hour <= $endHour,
        )));
        sort($disabled);

        $activeCount = ($endHour - $startHour + 1) - count($disabled);
        if ($activeCount < 1) {
            throw ValidationException::withMessages([
                'disabled_hours' => 'Minimal harus ada 1 jam booking yang aktif.',
            ]);
        }

        $schedule = BookingSchedule::current();
        $dateOverrides = $request->has('date_overrides')
            ? BookingSchedule::sanitizeDateOverrides($validated['date_overrides'] ?? [], $startHour, $endHour)
            : $schedule->normalizedDateOverrides();

        $schedule->update([
            'start_hour' => $startHour,
            'end_hour' => $endHour,
            'disabled_hours' => $disabled,
            'date_overrides' => $dateOverrides,
            'max_slots_per_time' => (int) $validated['max_slots_per_time'],
        ]);

        return back()->with('success', "Jadwal booking diperbarui menjadi {$schedule->rangeLabel()} ({$schedule->max_slots_per_time} slot/jam).");
    }

    /**
     * Create a direct booking for an existing or newly created user account.
     */
    public function storeOfflineBooking(Request $request): RedirectResponse
    {
        $schedule = BookingSchedule::current();
        $visitDate = (string) $request->input('visit_date', '');
        $allowedSlots = $schedule->timeSlots($visitDate !== '' ? $visitDate : null);

        $validated = $request->validate([
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'user_id' => ['required_if:customer_mode,existing', 'nullable', 'integer', 'exists:users,id'],
            'customer_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:120'],
            'phone' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:30'],
            'child_name' => ['nullable', 'string', 'max:120'],
            'child_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'child_gender' => ['nullable', Rule::in(['Laki', 'Perempuan'])],
            'treatment_ids' => ['required', 'array', 'min:1'],
            'treatment_ids.*' => ['required', 'integer', 'exists:treatments,id'],
            'visit_date' => ['required', 'date', 'after_or_equal:today'],
            'visit_time' => ['required', Rule::in($allowedSlots)],
            'payment_type' => ['required', Rule::in(['dp', 'lunas'])],
            'payment_method' => ['required', Rule::in(['cash', 'bri', 'qris'])],
            'status' => ['required', Rule::in([Booking::STATUS_VERIFIED, Booking::STATUS_PENDING])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'user_id.required_if' => 'Pilih akun user terlebih dahulu.',
            'customer_name.required_if' => 'Nama orang tua / pelanggan wajib diisi.',
            'phone.required_if' => 'Nomor WhatsApp / HP wajib diisi.',
            'treatment_ids.required' => 'Pilih minimal 1 layanan.',
            'visit_time.required' => 'Pilih slot jam kunjungan.',
            'visit_time.in' => 'Slot jam kunjungan yang dipilih sedang tutup atau tidak tersedia.',
        ]);

        if ($schedule->isDateClosed((string) $validated['visit_date'])) {
            throw ValidationException::withMessages([
                'visit_date' => 'Tanggal kunjungan yang dipilih sedang libur / tutup seharian.',
            ]);
        }

        $selectedTreatments = Treatment::query()
            ->whereIn('id', $validated['treatment_ids'])
            ->get()
            ->map(fn (Treatment $treatment) => [
                'id' => $treatment->slug,
                'title' => $treatment->title,
                'price_amount' => (int) $treatment->price_amount,
                'duration' => "{$treatment->duration_minutes} Menit",
            ])
            ->values()
            ->all();

        if (count($selectedTreatments) === 0) {
            throw ValidationException::withMessages([
                'treatment_ids' => 'Layanan yang dipilih tidak ditemukan.',
            ]);
        }

        $subtotal = array_sum(array_column($selectedTreatments, 'price_amount'));
        $taxAmount = (int) round($subtotal * 0.05);
        $totalAmount = max(0, $subtotal + $taxAmount);
        $paidAmount = $validated['payment_type'] === 'dp'
            ? min(Booking::DP_MIN_AMOUNT, $totalAmount)
            : $totalAmount;
        $remainingAmount = max(0, $totalAmount - $paidAmount);
        $maxSlotsPerTime = max(1, (int) $schedule->max_slots_per_time);

        $createdBooking = DB::transaction(function () use ($validated, $selectedTreatments, $subtotal, $taxAmount, $totalAmount, $paidAmount, $remainingAmount, $maxSlotsPerTime): Booking {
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

            if ($validated['customer_mode'] === 'existing') {
                $customer = User::query()
                    ->where('id', $validated['user_id'])
                    ->where('role', User::ROLE_USER)
                    ->first();

                if (! $customer) {
                    throw ValidationException::withMessages([
                        'user_id' => 'Akun user tidak valid.',
                    ]);
                }
            } else {
                $customer = new User([
                    'name' => trim((string) $validated['customer_name']),
                    'email' => $this->generateWalkInEmail(),
                    'password' => Hash::make(Str::random(24)),
                    'phone' => trim((string) $validated['phone']),
                    'child_name' => $validated['child_name'] ? trim((string) $validated['child_name']) : null,
                    'child_birth_date' => $validated['child_birth_date'] ?: null,
                    'child_gender' => $validated['child_gender'] ?: null,
                ]);
                $customer->role = User::ROLE_USER;
                $customer->is_active = true;
                $customer->email_verified_at = now();
                $customer->save();
            }

            $status = $validated['status'];

            return $customer->bookings()->create([
                'booking_code' => Booking::generateUniqueCode(),
                'treatments' => $selectedTreatments,
                'visit_date' => $validated['visit_date'],
                'visit_time' => $validated['visit_time'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: 'Pesanan oleh SuperAdmin',
                'voucher_code' => null,
                'discount_percent' => 0,
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'status' => $status,
                'verified_at' => $status === Booking::STATUS_VERIFIED ? now() : null,
            ]);
        });

        return back()->with('success', "Pesanan {$createdBooking->booking_code} berhasil ditambahkan.");
    }

    private function generateWalkInEmail(): string
    {
        do {
            $email = 'offline.'.Str::lower(Str::random(8)).'@aurorababyspa.local';
        } while (User::where('email', $email)->exists());

        return $email;
    }
}

