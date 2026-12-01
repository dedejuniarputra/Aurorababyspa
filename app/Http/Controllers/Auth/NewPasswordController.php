<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordRules;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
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

class NewPasswordController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    /**
     * Display the 4-digit OTP verification view.
     */
    public function showOtp(Request $request): Response|RedirectResponse
    {
        $sessionEmail = $request->session()->get(PasswordResetLinkController::RESET_SESSION_KEY.'.email');
        $email = is_string($sessionEmail)
            ? $sessionEmail
            : (is_string($request->query('email')) ? Str::lower(trim($request->query('email'))) : '');

        if ($email === '') {
            return redirect()->route('password.request');
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        $cooldown = 0;

        if ($record && $record->created_at) {
            $elapsed = max(0, now()->timestamp - Carbon::parse($record->created_at)->timestamp);
            $cooldown = max(0, PasswordResetLinkController::RESEND_COOLDOWN_SECONDS - $elapsed);
        }

        return Inertia::render('Auth/VerifyOtp', [
            'email' => $email,
            'cooldown' => $cooldown,
        ]);
    }

    /**
     * Verify the 4-digit OTP and authorize access to the new password form.
     *
     * @throws ValidationException
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $emailInput = $request->input('email');
        if (! is_string($emailInput) || trim($emailInput) === '') {
            $emailInput = $request->session()->get(PasswordResetLinkController::RESET_SESSION_KEY.'.email');
        }

        $request->merge(array_filter([
            'email' => is_string($emailInput) ? Str::lower(trim($emailInput)) : null,
            'otp' => is_string($request->input('otp')) ? trim($request->input('otp')) : null,
        ], fn ($value) => $value !== null));

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'otp' => ['required', 'string', 'digits:4'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 4 digit angka.',
        ]);

        $throttleKey = Str::transliterate('reset-otp:'.$validated['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'otp' => ["Terlalu banyak percobaan OTP. Silakan coba lagi dalam {$seconds} detik."],
            ]);
        }

        $record = DB::table('password_reset_tokens')->where('email', $validated['email'])->first();
        $user = User::where('email', $validated['email'])->first();

        $isExpired = ! $record || ! $record->created_at
            || Carbon::parse($record->created_at)->addMinutes(self::OTP_TTL_MINUTES)->isPast();

        if ($isExpired || ! $user || ! Hash::check($validated['otp'], $record->token)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'otp' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        // Replace the 4-digit OTP with a single-use verified token bound to this session.
        $verifiedToken = Str::random(64);

        DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->update([
                'token' => Hash::make($verifiedToken),
                'created_at' => now(),
            ]);

        $request->session()->put(PasswordResetLinkController::RESET_SESSION_KEY, [
            'email' => $validated['email'],
            'verified_token' => $verifiedToken,
        ]);

        RateLimiter::clear($throttleKey);

        return redirect()
            ->route('password.reset')
            ->with('success', 'Kode OTP terverifikasi. Silakan buat kata sandi baru.');
    }

    /**
     * Display the new password view only after OTP verification.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $state = $this->verifiedResetState($request);

        if (! $state) {
            return redirect()
                ->route('password.request')
                ->with('error', 'Silakan verifikasi kode OTP terlebih dahulu.');
        }

        return Inertia::render('Auth/ResetPassword', [
            'email' => $state['email'],
        ]);
    }

    /**
     * Update the user's password for an OTP-verified reset session.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $state = $this->verifiedResetState($request);

        if (! $state) {
            return redirect()
                ->route('password.request')
                ->with('error', 'Sesi verifikasi OTP tidak valid atau telah berakhir. Silakan ulangi.');
        }

        $validated = $request->validate([
            'password' => PasswordRules::rules(),
        ], PasswordRules::messages());

        $state['user']->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $state['email'])->delete();
        $request->session()->forget(PasswordResetLinkController::RESET_SESSION_KEY);

        event(new PasswordReset($state['user']));

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }

    /**
     * Ensure the current session holds an active, unexpired OTP verification proof.
     *
     * @return array{email: string, user: User}|null
     */
    private function verifiedResetState(Request $request): ?array
    {
        $state = $request->session()->get(PasswordResetLinkController::RESET_SESSION_KEY);

        if (! is_array($state) || empty($state['email']) || empty($state['verified_token'])) {
            return null;
        }

        $email = $state['email'];
        $verifiedToken = $state['verified_token'];

        if (! is_string($email) || ! is_string($verifiedToken)) {
            $request->session()->forget(PasswordResetLinkController::RESET_SESSION_KEY);

            return null;
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        $user = User::where('email', $email)->first();

        $isExpired = ! $record || ! $record->created_at
            || Carbon::parse($record->created_at)->addMinutes(self::OTP_TTL_MINUTES)->isPast();

        if ($isExpired || ! $user || ! Hash::check($verifiedToken, $record->token)) {
            $request->session()->forget(PasswordResetLinkController::RESET_SESSION_KEY);

            return null;
        }

        return [
            'email' => $email,
            'user' => $user,
        ];
    }
}
