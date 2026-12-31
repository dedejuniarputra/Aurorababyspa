<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAttendance extends Model
{
    public const STATUS_HADIR = 'hadir';

    public const STATUS_IZIN = 'izin';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_ALPHA = 'alpha';

    public const STATUSES = [
        self::STATUS_HADIR,
        self::STATUS_IZIN,
        self::STATUS_SAKIT,
        self::STATUS_ALPHA,
    ];

    protected $fillable = [
        'user_id',
        'attendance_date',
        'status',
        'check_in_time',
        'check_out_time',
        'notes',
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
}

