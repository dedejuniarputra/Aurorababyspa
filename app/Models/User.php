<?php

namespace App\Models;

use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KARYAWAN = 'karyawan';

    public const ROLE_USER = 'user';

    public const ROLES = [
        self::ROLE_SUPERADMIN,
        self::ROLE_ADMIN,
        self::ROLE_KARYAWAN,
        self::ROLE_USER,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'child_name',
        'child_birth_date',
        'child_gender',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isKaryawan(): bool
    {
        return $this->role === self::ROLE_KARYAWAN;
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Send the Indonesian branded email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Resolve the default dashboard route name for the user's role.
     */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPERADMIN => 'superadmin.dashboard',
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_KARYAWAN => 'karyawan.home',
            default => 'user.home',
        };
    }

    /**
     * Resolve the relative dashboard URL for the user's role.
     */
    public function dashboardUrl(): string
    {
        return route($this->dashboardRoute(), absolute: false);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Resolve profile photo from saved OAuth avatar URL or registered email (Gravatar).
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if (is_string($value) && Str::startsWith($value, ['http://', 'https://'])) {
                return $value;
            }

            if (! is_string($this->email) || trim($this->email) === '') {
                return null;
            }

            $hash = md5(strtolower(trim($this->email)));

            return "https://www.gravatar.com/avatar/{$hash}?s=160&d=404";
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'child_birth_date' => 'date:Y-m-d',
            'baby_stamps' => 'integer',
            'mom_stamps' => 'integer',
            'password' => 'hashed',
        ];
    }
}
