<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public const RESEND_COOLDOWN_SECONDS = 60;

    public const DAILY_OTP_LIMIT = 5;

    public const DAILY_OTP_WINDOW_SECONDS = 86400;

    public const RESET_SESSION_KEY = 'password_reset';

    /**
     * Build the per-email 24-hour OTP rate-limiter key.
     */
    public static function dailyThrottleKey(string $email): string
    {
        return Str::transliterate('reset-otp-daily:'.Str::lower(trim($email)));
    }

    /**
     * Display the password reset OTP request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * Generate a 4-digit OTP and send it to a registered email.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        return $this->issueOtp($request, 'email', 'Kode OTP telah dikirim ke email Anda.');
    }

    /**
     * Resend a fresh 4-digit OTP after the 1-minute cooldown expires.
     *
     * @throws ValidationException
     */
    public function resend(Request $request): RedirectResponse
    {
        if (! $request->filled('email') && is_string($sessionEmail = $request->session()->get(self::RESET_SESSION_KEY.'.email'))) {
            $request->merge(['email' => $sessionEmail]);
        }

        return $this->issueOtp($request, 'resend', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    /**
     * Validate registered email, enforce daily & resend limits, and send a 4-digit OTP.
     *
     * @throws ValidationException
     */
    private function issueOtp(Request $request, string $errorKey, string $successMessage): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Email belum terdaftar.'],
            ]);
        }

        $dailyKey = self::dailyThrottleKey($user->email);

        if (RateLimiter::tooManyAttempts($dailyKey, self::DAILY_OTP_LIMIT)) {
            throw ValidationException::withMessages([
                $errorKey => ['Batas maksimal pengiriman OTP (5 kali) telah tercapai. Bisa dicoba kembali setelah 24 jam.'],
            ]);
        }

        $existing = DB::table('password_reset_tokens')->where('email', $user->email)->first();

        if ($existing && $existing->created_at) {
            $elapsed = max(0, now()->timestamp - Carbon::parse($existing->created_at)->timestamp);

            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $remaining = self::RESEND_COOLDOWN_SECONDS - $elapsed;

                throw ValidationException::withMessages([
                    $errorKey => ["Tunggu {$remaining} detik sebelum meminta kode OTP baru."],
                ]);
            }
        }

        $otp = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        $user->notify(new ResetPasswordOtpNotification($otp));

        RateLimiter::hit($dailyKey, self::DAILY_OTP_WINDOW_SECONDS);

        // Reset any previously verified proof so the new OTP must be verified first.
        $request->session()->put(self::RESET_SESSION_KEY, [
            'email' => $user->email,
        ]);

        return redirect()
            ->route('password.otp')
            ->with('success', $successMessage);
    }
}
