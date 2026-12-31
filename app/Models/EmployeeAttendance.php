<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAttendance extends Model
{
    public const STATUS_HADIR = 'hadir';

    public const STATUS_IZIN = 'izin';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_CUTI = 'cuti';

    public const STATUS_LIBUR = 'libur';

    public const STATUS_ALPHA = 'alpha';

    public const STATUSES = [
        self::STATUS_HADIR,
        self::STATUS_IZIN,
        self::STATUS_SAKIT,
        self::STATUS_CUTI,
        self::STATUS_LIBUR,
        self::STATUS_ALPHA,
    ];

    protected $fillable = [
        'user_id',
        'attendance_date',
        'status',
        'check_in_time',
        'check_in_photo_path',
        'check_out_time',
        'check_out_photo_path',
        'notes',
        'proof_path',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function checkInPhotoUrl(): ?string
    {
        return $this->check_in_photo_path ? '/'.ltrim($this->check_in_photo_path, '/') : null;
    }

    public function checkOutPhotoUrl(): ?string
    {
        return $this->check_out_photo_path ? '/'.ltrim($this->check_out_photo_path, '/') : null;
    }

    public function proofUrl(): ?string
    {
        return $this->proof_path ? '/'.ltrim($this->proof_path, '/') : null;
    }
}

