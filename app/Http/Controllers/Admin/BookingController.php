<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function __invoke(): Response
    {
        $bookings = Booking::query()
            ->with('user:id,name,email,phone,child_name,child_birth_date,child_gender')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'user_id' => $booking->user_id,
                'booking_code' => $booking->booking_code,
                'customer_name' => $booking->user?->name ?? '-',
                'email' => $booking->user?->email ?? '-',
                'child_name' => $booking->user?->child_name,
                'child_birth_date' => $booking->user?->child_birth_date?->format('Y-m-d'),
                'child_gender' => $booking->user?->child_gender,
                'phone' => $booking->user?->phone ?? '-',
                'treatments' => $booking->treatments ?? [],
                'visit_date' => $booking->visit_date?->format('Y-m-d'),
                'visit_time' => $booking->visit_time,
                'payment_type' => $booking->payment_type,
                'paid_amount' => $booking->paid_amount,
                'remaining_amount' => $booking->remaining_amount,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status,
                'created_at' => $booking->created_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('SuperAdmin/Pesanan', [
            'bookings' => $bookings,
            'bookingSchedule' => BookingSchedule::current()->toFrontendArray(),
        ]);
    }

    /**
     * Update a booking verification status from the admin/staff orders table.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => $this->statusValidationRules(),
        ]);

        $status = $validated['status'];

        $booking->update([
            'status' => $status,
            'verified_at' => $status === Booking::STATUS_VERIFIED ? now() : null,
        ]);

        return back()->with('success', "Status pesanan {$booking->booking_code} diubah menjadi {$this->statusLabel($status)}.");
    }

    /**
     * Update status for multiple selected bookings at once.
     */
    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:bookings,id'],
            'status' => $this->statusValidationRules(),
        ]);

        $status = $validated['status'];

        $updated = Booking::query()
            ->whereIn('id', $validated['ids'])
            ->update([
                'status' => $status,
                'verified_at' => $status === Booking::STATUS_VERIFIED ? now() : null,
                'updated_at' => now(),
            ]);

        return back()->with('success', "{$updated} pesanan diubah menjadi {$this->statusLabel($status)}.");
    }

    /**
     * Permanently delete a booking record.
     */
    public function destroy(Booking $booking): RedirectResponse
    {
        $code = $booking->booking_code;
        $booking->delete();

        return back()->with('success', "Pesanan {$code} berhasil dihapus permanen.");
    }

    /**
     * Permanently delete multiple selected booking records at once.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:bookings,id'],
        ]);

        $deleted = Booking::query()
            ->whereIn('id', $validated['ids'])
            ->delete();

        return back()->with('success', "{$deleted} pesanan berhasil dihapus permanen.");
    }

    /**
     * @return array<int, mixed>
     */
    private function statusValidationRules(): array
    {
        return [
            'required',
            'string',
            Rule::in([Booking::STATUS_PENDING, Booking::STATUS_VERIFIED, Booking::STATUS_CANCELLED]),
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            Booking::STATUS_VERIFIED => 'Setuju',
            Booking::STATUS_CANCELLED => 'Batal',
            default => 'Pending',
        };
    }
}
