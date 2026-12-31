<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeCommission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeManagementController extends Controller
{
    public function attendance(): Response
    {
        $employees = $this->employeesList();

        $attendances = EmployeeAttendance::query()
            ->with('employee:id,name,email,phone,is_active')
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (EmployeeAttendance $attendance): array => [
                'id' => $attendance->id,
                'user_id' => $attendance->user_id,
                'employee_name' => $attendance->employee?->name ?? '-',
                'employee_email' => $attendance->employee?->email ?? '-',
                'employee_phone' => $attendance->employee?->phone ?? '-',
                'attendance_date' => $attendance->attendance_date?->format('Y-m-d'),
                'status' => $attendance->status,
                'check_in_time' => $attendance->check_in_time,
                'check_in_photo_url' => $attendance->checkInPhotoUrl(),
                'check_out_time' => $attendance->check_out_time,
                'check_out_photo_url' => $attendance->checkOutPhotoUrl(),
                'notes' => $attendance->notes,
                'proof_url' => $attendance->proofUrl(),
            ])
            ->values();

        return Inertia::render('SuperAdmin/AbsensiKaryawan', [
            'employees' => $employees,
            'attendances' => $attendances,
        ]);
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_KARYAWAN),
            ],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', Rule::in(EmployeeAttendance::STATUSES)],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required' => 'Pilih karyawan terlebih dahulu.',
            'user_id.exists' => 'Akun karyawan tidak ditemukan.',
            'attendance_date.required' => 'Tanggal absensi wajib diisi.',
        ]);

        $employee = User::findOrFail($validated['user_id']);
        $isPresent = $validated['status'] === EmployeeAttendance::STATUS_HADIR;

        EmployeeAttendance::query()->updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'status' => $validated['status'],
                'check_in_time' => $isPresent ? ($validated['check_in_time'] ?: null) : null,
                'check_out_time' => $isPresent ? ($validated['check_out_time'] ?: null) : null,
                'notes' => $validated['notes'] ? trim((string) $validated['notes']) : null,
            ],
        );

        return back()->with('success', "Absensi {$employee->name} berhasil disimpan.");
    }

    public function destroyAttendance(EmployeeAttendance $attendance): RedirectResponse
    {
        $name = $attendance->employee?->name ?? 'karyawan';
        $attendance->delete();

        return back()->with('success', "Data absensi {$name} berhasil dihapus.");
    }

    public function commission(): Response
    {
        $employees = $this->employeesList();

        $commissions = EmployeeCommission::query()
            ->with(['employee:id,name,email,phone', 'booking:id,booking_code,visit_date'])
            ->orderByDesc('commission_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (EmployeeCommission $commission): array => [
                'id' => $commission->id,
                'user_id' => $commission->user_id,
                'booking_id' => $commission->booking_id,
                'booking_code' => $commission->booking?->booking_code,
                'employee_name' => $commission->employee?->name ?? '-',
                'employee_email' => $commission->employee?->email ?? '-',
                'commission_date' => $commission->commission_date?->format('Y-m-d'),
                'service_name' => $commission->service_name,
                'service_amount' => (int) $commission->service_amount,
                'commission_rate' => (int) $commission->commission_rate,
                'commission_amount' => (int) $commission->commission_amount,
                'status' => $commission->status,
                'paid_at' => $commission->paid_at?->toIso8601String(),
                'notes' => $commission->notes,
            ])
            ->values();

        $verifiedBookings = Booking::query()
            ->with('user:id,name,child_name')
            ->where('status', Booking::STATUS_VERIFIED)
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (Booking $booking): array {
                $titles = collect($booking->treatments ?? [])->pluck('title')->filter()->values()->all();

                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'customer_name' => $booking->user?->name ?? 'Pelanggan',
                    'visit_date' => $booking->visit_date?->format('Y-m-d'),
                    'service_name' => count($titles) > 0 ? implode(', ', $titles) : 'Treatment Spa',
                    'service_amount' => (int) ($booking->subtotal_amount ?: $booking->total_amount),
                ];
            })
            ->values();

        return Inertia::render('SuperAdmin/KomisiKaryawan', [
            'employees' => $employees,
            'commissions' => $commissions,
            'verifiedBookings' => $verifiedBookings,
        ]);
    }

    public function storeCommission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_KARYAWAN),
            ],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'commission_date' => ['required', 'date'],
            'service_name' => ['required', 'string', 'max:150'],
            'service_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'commission_rate' => ['required', 'integer', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', Rule::in(EmployeeCommission::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required' => 'Pilih karyawan terlebih dahulu.',
            'user_id.exists' => 'Akun karyawan tidak ditemukan.',
            'commission_date.required' => 'Tanggal komisi wajib diisi.',
            'service_name.required' => 'Nama layanan / pekerjaan wajib diisi.',
        ]);

        $employee = User::findOrFail($validated['user_id']);
        $serviceAmount = (int) $validated['service_amount'];
        $rate = (int) $validated['commission_rate'];
        $computedAmount = (int) round(($serviceAmount * $rate) / 100);
        $commissionAmount = $validated['commission_amount'] !== null
            ? (int) $validated['commission_amount']
            : $computedAmount;

        EmployeeCommission::create([
            'user_id' => $validated['user_id'],
            'booking_id' => $validated['booking_id'] ?: null,
            'commission_date' => $validated['commission_date'],
            'service_name' => trim((string) $validated['service_name']),
            'service_amount' => $serviceAmount,
            'commission_rate' => $rate,
            'commission_amount' => $commissionAmount,
            'status' => $validated['status'],
            'paid_at' => $validated['status'] === EmployeeCommission::STATUS_PAID ? now() : null,
            'notes' => $validated['notes'] ? trim((string) $validated['notes']) : null,
        ]);

        return back()->with('success', "Komisi {$employee->name} berhasil ditambahkan.");
    }

    public function toggleCommissionStatus(EmployeeCommission $commission): RedirectResponse
    {
        $nextStatus = $commission->status === EmployeeCommission::STATUS_PAID
            ? EmployeeCommission::STATUS_PENDING
            : EmployeeCommission::STATUS_PAID;

        $commission->update([
            'status' => $nextStatus,
            'paid_at' => $nextStatus === EmployeeCommission::STATUS_PAID ? now() : null,
        ]);

        $label = $nextStatus === EmployeeCommission::STATUS_PAID ? 'Sudah Dibayar' : 'Belum Dibayar';

        return back()->with('success', "Status komisi diubah menjadi {$label}.");
    }

    public function destroyCommission(EmployeeCommission $commission): RedirectResponse
    {
        $name = $commission->employee?->name ?? 'karyawan';
        $commission->delete();

        return back()->with('success', "Data komisi {$name} berhasil dihapus permanen.");
    }

    /**
     * @return Collection<int, array{id: int, name: string, email: string, phone: string, is_active: bool}>
     */
    private function employeesList(): Collection
    {
        return User::query()
            ->where('role', User::ROLE_KARYAWAN)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'is_active'])
            ->map(fn (User $employee): array => [
                'id' => $employee->id,
                'name' => $employee->name,
                'email' => $employee->email,
                'phone' => $employee->phone ?? '-',
                'is_active' => (bool) $employee->is_active,
            ])
            ->values();
    }
}

