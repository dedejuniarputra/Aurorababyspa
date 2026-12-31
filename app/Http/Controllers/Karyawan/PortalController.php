<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSchedule;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeCommission;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function home(Request $request): Response
    {
        /** @var User $employee */
        $employee = $request->user();
        $todayIso = today()->toDateString();

        $todayRecord = EmployeeAttendance::query()
            ->where('user_id', $employee->id)
            ->whereDate('attendance_date', $todayIso)
            ->first();

        $attendanceRows = EmployeeAttendance::query()
            ->where('user_id', $employee->id)
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        $recentAttendances = $this->groupAttendanceHistory($attendanceRows);

        $todaySchedulesCount = Booking::query()
            ->where('status', Booking::STATUS_VERIFIED)
            ->whereDate('visit_date', $todayIso)
            ->count();

        $commissionsQuery = EmployeeCommission::query()->where('user_id', $employee->id);
        $totalIncome = (int) (clone $commissionsQuery)->sum('commission_amount');
        $paidIncome = (int) (clone $commissionsQuery)->where('status', EmployeeCommission::STATUS_PAID)->sum('commission_amount');
        $pendingIncome = (int) (clone $commissionsQuery)->where('status', EmployeeCommission::STATUS_PENDING)->sum('commission_amount');

        $holidayDates = EmployeeAttendance::query()
            ->where('user_id', $employee->id)
            ->where('status', EmployeeAttendance::STATUS_LIBUR)
            ->orderBy('attendance_date')
            ->get(['id', 'attendance_date', 'notes'])
            ->filter(fn (EmployeeAttendance $row): bool => $row->attendance_date !== null)
            ->map(fn (EmployeeAttendance $row): array => [
                'id' => $row->id,
                'date' => $row->attendance_date->format('Y-m-d'),
                'notes' => $row->notes,
            ])
            ->values();

        return Inertia::render('Karyawan/Home', [
            'todayAttendance' => $todayRecord ? $this->formatAttendance($todayRecord) : null,
            'recentAttendances' => $recentAttendances,
            'holidayDates' => $holidayDates,
            'todaySchedulesCount' => $todaySchedulesCount,
            'commissionSummary' => [
                'total' => $totalIncome,
                'paid' => $paidIncome,
                'pending' => $pendingIncome,
            ],
        ]);
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', Rule::in(['check_in', 'check_out', 'izin', 'sakit', 'cuti', 'libur'])],
            'attendance_date' => ['required_if:action_type,libur', 'nullable', 'date'],
            'start_date' => ['required_if:action_type,cuti', 'nullable', 'date'],
            'end_date' => ['required_if:action_type,cuti', 'nullable', 'date', 'after_or_equal:start_date'],
            'editing_holiday_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'attendance_date.required_if' => 'Tanggal libur wajib dipilih.',
            'start_date.required_if' => 'Tanggal mulai cuti wajib diisi.',
            'end_date.required_if' => 'Tanggal selesai cuti wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai cuti harus sama atau setelah tanggal mulai.',
            'photo.image' => 'File selfie harus berupa gambar (JPG/PNG/WebP).',
            'photo.max' => 'Ukuran foto selfie maksimal 4 MB.',
            'proof.mimes' => 'Bukti sakit harus berupa gambar (JPG/PNG/WebP) atau PDF.',
            'proof.max' => 'Ukuran file bukti maksimal 4 MB.',
        ]);

        /** @var User $employee */
        $employee = $request->user();
        $date = $validated['attendance_date'] ?? today()->toDateString();
        $action = $validated['action_type'];
        $notes = ! empty($validated['notes']) ? trim((string) $validated['notes']) : null;

        if ($action === 'libur') {
            $targetDate = Carbon::parse($date);
            $earliestAllowedMonth = now()->startOfMonth();
            if ($targetDate->copy()->startOfMonth()->lt($earliestAllowedMonth)) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Tanggal libur tidak boleh dipilih pada bulan yang sudah lewat.',
                ]);
            }

            if (! empty($validated['editing_holiday_id'])) {
                $editingRecord = EmployeeAttendance::query()
                    ->where('id', $validated['editing_holiday_id'])
                    ->where('user_id', $employee->id)
                    ->where('status', EmployeeAttendance::STATUS_LIBUR)
                    ->firstOrFail();

                $conflict = EmployeeAttendance::query()
                    ->where('user_id', $employee->id)
                    ->whereDate('attendance_date', $targetDate->toDateString())
                    ->where('id', '!=', $editingRecord->id)
                    ->first();

                if ($conflict) {
                    $message = $conflict->status === EmployeeAttendance::STATUS_LIBUR
                        ? 'Tanggal tersebut sudah dipilih sebagai hari libur.'
                        : 'Tanggal tersebut sudah memiliki catatan absensi lain.';
                    throw ValidationException::withMessages([
                        'attendance_date' => $message,
                    ]);
                }

                $usedInTargetMonth = EmployeeAttendance::query()
                    ->where('user_id', $employee->id)
                    ->where('status', EmployeeAttendance::STATUS_LIBUR)
                    ->whereYear('attendance_date', $targetDate->year)
                    ->whereMonth('attendance_date', $targetDate->month)
                    ->where('id', '!=', $editingRecord->id)
                    ->count();

                if ($usedInTargetMonth >= 3) {
                    throw ValidationException::withMessages([
                        'attendance_date' => 'Kuota libur pada bulan tujuan sudah mencapai batas maksimal 3 kali.',
                    ]);
                }

                $editingRecord->attendance_date = $targetDate->toDateString();
                $editingRecord->save();

                return back()->with('success', 'Tanggal libur berhasil diperbarui.');
            }

            $alreadyHoliday = EmployeeAttendance::query()
                ->where('user_id', $employee->id)
                ->whereDate('attendance_date', $targetDate->toDateString())
                ->where('status', EmployeeAttendance::STATUS_LIBUR)
                ->exists();

            if ($alreadyHoliday) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Tanggal tersebut sudah dipilih sebagai hari libur. Gunakan tombol Edit untuk mengganti tanggal.',
                ]);
            }

            $usedInMonth = EmployeeAttendance::query()
                ->where('user_id', $employee->id)
                ->where('status', EmployeeAttendance::STATUS_LIBUR)
                ->whereYear('attendance_date', $targetDate->year)
                ->whereMonth('attendance_date', $targetDate->month)
                ->count();

            if ($usedInMonth >= 3) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Kuota libur pada bulan tersebut sudah mencapai batas maksimal 3 kali.',
                ]);
            }
        }

        if ($action === 'cuti') {
            $startDate = Carbon::parse($validated['start_date'])->startOfDay();
            $endDate = Carbon::parse($validated['end_date'])->startOfDay();
            $totalDays = (int) $startDate->diffInDays($endDate) + 1;

            if ($totalDays > 366) {
                throw ValidationException::withMessages([
                    'end_date' => 'Rentang cuti maksimal 1 tahun (366 hari) dalam satu pengajuan.',
                ]);
            }

            DB::transaction(function () use ($employee, $startDate, $endDate, $notes): void {
                foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
                    $attendance = EmployeeAttendance::query()->firstOrNew([
                        'user_id' => $employee->id,
                        'attendance_date' => $day->toDateString(),
                    ]);
                    $attendance->status = EmployeeAttendance::STATUS_CUTI;
                    $attendance->check_in_time = null;
                    $attendance->check_out_time = null;
                    $attendance->notes = $notes ?: 'Cuti Karyawan';
                    if ($attendance->proof_path) {
                        $this->deleteAttendanceFile($attendance->proof_path, 'images/attendance-proofs/');
                        $attendance->proof_path = null;
                    }
                    $attendance->save();
                }
            });

            return back()->with('success', "Pengajuan Cuti ({$totalDays} hari) berhasil dicatat.");
        }

        $attendance = EmployeeAttendance::query()->firstOrNew([
            'user_id' => $employee->id,
            'attendance_date' => $date,
        ]);

        if (in_array($action, ['izin', 'sakit', 'libur'], true)) {
            $attendance->status = $action;
            $attendance->check_in_time = null;
            $attendance->check_out_time = null;
            $attendance->notes = $action === 'libur' ? ($notes ?: 'Libur Karyawan') : $notes;

            if ($action === 'sakit' && $request->hasFile('proof')) {
                $this->deleteAttendanceFile($attendance->proof_path, 'images/attendance-proofs/');
                $attendance->proof_path = $this->storeAttendanceFile($request->file('proof'), 'images/attendance-proofs');
            } elseif ($action !== 'sakit' && $attendance->proof_path) {
                $this->deleteAttendanceFile($attendance->proof_path, 'images/attendance-proofs/');
                $attendance->proof_path = null;
            }

            $attendance->save();

            if ($action === 'libur') {
                return back()->with('success', 'Tanggal libur berhasil disimpan.');
            }

            $label = match ($action) {
                'izin' => 'Izin',
                'sakit' => 'Sakit',
                default => 'Cuti',
            };

            return back()->with('success', "Pengajuan {$label} berhasil dicatat.");
        }

        $nowTime = now()->format('H:i');
        $attendance->status = EmployeeAttendance::STATUS_HADIR;
        if ($notes !== null) {
            $attendance->notes = $notes;
        }

        $photoPath = $request->hasFile('photo')
            ? $this->storeAttendanceFile($request->file('photo'), 'images/attendance-selfies')
            : null;

        if ($action === 'check_in') {
            if ($photoPath) {
                $this->deleteAttendanceFile($attendance->check_in_photo_path, 'images/attendance-selfies/');
            }
            $attendance->check_in_time = $attendance->check_in_time ?: $nowTime;
            if ($photoPath) {
                $attendance->check_in_photo_path = $photoPath;
            }
            $attendance->save();

            return back()->with('success', "Absen masuk tercatat pukul {$attendance->check_in_time} WIB.");
        }

        if ($photoPath) {
            $this->deleteAttendanceFile($attendance->check_out_photo_path, 'images/attendance-selfies/');
        }
        $attendance->check_out_time = $nowTime;
        if ($photoPath) {
            $attendance->check_out_photo_path = $photoPath;
        }
        $attendance->save();

        return back()->with('success', "Absen pulang tercatat pukul {$attendance->check_out_time} WIB.");
    }

    public function destroyHoliday(Request $request, EmployeeAttendance $attendance): RedirectResponse
    {
        /** @var User $employee */
        $employee = $request->user();

        if (
            $attendance->user_id !== $employee->id ||
            $attendance->status !== EmployeeAttendance::STATUS_LIBUR
        ) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus data libur ini.');
        }

        $attendance->delete();

        return back()->with('success', 'Tanggal libur berhasil dihapus.');
    }

    public function schedule(): Response
    {
        $schedules = Booking::query()
            ->with('user:id,name,phone,child_name,child_birth_date,child_gender')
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
                    'child_name' => $booking->user?->child_name ?? '-',
                    'phone' => $booking->user?->phone ?? '-',
                    'treatment_label' => count($titles) > 0 ? implode(', ', $titles) : 'Treatment Spa',
                    'notes' => $booking->notes,
                ];
            })
            ->values();

        return Inertia::render('Karyawan/Jadwal', [
            'schedules' => $schedules,
            'bookingSchedule' => BookingSchedule::current()->toFrontendArray(),
        ]);
    }

    public function income(Request $request): Response
    {
        /** @var User $employee */
        $employee = $request->user();

        $commissions = EmployeeCommission::query()
            ->with('booking:id,booking_code')
            ->where('user_id', $employee->id)
            ->orderByDesc('commission_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (EmployeeCommission $row): array => [
                'id' => $row->id,
                'booking_code' => $row->booking?->booking_code,
                'commission_date' => $row->commission_date?->format('Y-m-d'),
                'service_name' => $row->service_name,
                'service_amount' => (int) $row->service_amount,
                'commission_rate' => (int) $row->commission_rate,
                'commission_amount' => (int) $row->commission_amount,
                'status' => $row->status,
                'paid_at' => $row->paid_at?->toIso8601String(),
                'notes' => $row->notes,
            ])
            ->values();

        $total = $commissions->sum('commission_amount');
        $paid = $commissions->where('status', EmployeeCommission::STATUS_PAID)->sum('commission_amount');
        $pending = $commissions->where('status', EmployeeCommission::STATUS_PENDING)->sum('commission_amount');

        return Inertia::render('Karyawan/Pendapatan', [
            'commissions' => $commissions,
            'summary' => [
                'total' => (int) $total,
                'paid' => (int) $paid,
                'pending' => (int) $pending,
                'count' => $commissions->count(),
            ],
        ]);
    }

    public function profile(): Response
    {
        return Inertia::render('Karyawan/Profile');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'phone.min' => 'Nomor WhatsApp / telepon minimal 9 karakter.',
            'phone.regex' => 'Format nomor WhatsApp / telepon tidak valid.',
        ]);

        /** @var User $employee */
        $employee = $request->user();
        $employee->update([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ]);

        return back()->with('success', 'Profil karyawan berhasil diperbarui.');
    }

    private function storeAttendanceFile(UploadedFile $file, string $relativeDir): string
    {
        $directory = public_path($relativeDir);
        File::ensureDirectoryExists($directory);

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid().'.'.$extension;
        $file->move($directory, $filename);

        return $relativeDir.'/'.$filename;
    }

    private function deleteAttendanceFile(?string $path, string $allowedPrefix): void
    {
        if (! is_string($path) || ! Str::startsWith($path, $allowedPrefix)) {
            return;
        }

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    /**
     * Collapse consecutive cuti records with matching notes into single date-range entries.
     *
     * @param  \Illuminate\Support\Collection<int, EmployeeAttendance>  $rows
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function groupAttendanceHistory($rows)
    {
        $grouped = [];

        foreach ($rows as $row) {
            $item = $this->formatAttendance($row);
            $item['attendance_end_date'] = $item['attendance_date'];
            $item['days_count'] = 1;

            $lastIndex = count($grouped) - 1;
            if (
                $lastIndex >= 0 &&
                $item['status'] === EmployeeAttendance::STATUS_CUTI &&
                $grouped[$lastIndex]['status'] === EmployeeAttendance::STATUS_CUTI &&
                ($item['notes'] ?? '') === ($grouped[$lastIndex]['notes'] ?? '') &&
                $item['attendance_date'] !== null &&
                $grouped[$lastIndex]['attendance_date'] !== null
            ) {
                $prevStart = Carbon::parse($grouped[$lastIndex]['attendance_date']);
                $currDate = Carbon::parse($item['attendance_date']);
                if ($currDate->copy()->addDay()->isSameDay($prevStart)) {
                    $grouped[$lastIndex]['attendance_date'] = $item['attendance_date'];
                    $grouped[$lastIndex]['days_count'] += 1;
                    continue;
                }
            }

            $grouped[] = $item;
        }

        return collect($grouped);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttendance(EmployeeAttendance $row): array
    {
        return [
            'id' => $row->id,
            'attendance_date' => $row->attendance_date?->format('Y-m-d'),
            'status' => $row->status,
            'check_in_time' => $row->check_in_time,
            'check_in_photo_url' => $row->checkInPhotoUrl(),
            'check_out_time' => $row->check_out_time,
            'check_out_photo_url' => $row->checkOutPhotoUrl(),
            'notes' => $row->notes,
            'proof_url' => $row->proofUrl(),
        ];
    }
}

