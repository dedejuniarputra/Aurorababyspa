<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_otp_request_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertStatus(200);
    }

    public function test_otp_cannot_be_requested_for_unregistered_email(): void
    {
        $response = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'belum@terdaftar.com',
        ]);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHasErrors(['email' => 'Email belum terdaftar.']);
    }

    public function test_otp_can_be_requested_for_registered_email_and_redirects_to_otp_page(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertRedirect(route('password.otp', absolute: false));
        Notification::assertSentTo($user, ResetPasswordOtpNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_otp_cannot_be_resent_within_one_minute(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        $response = $this->from('/forgot-password/otp')->post('/forgot-password/otp/resend', [
            'email' => $user->email,
        ]);

        $response->assertSessionHasErrors(['resend']);
        Notification::assertSentToTimes($user, ResetPasswordOtpNotification::class, 1);
    }

    public function test_otp_cannot_be_requested_more_than_five_times_in_24_hours(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $dailyKey = PasswordResetLinkController::dailyThrottleKey($user->email);

        for ($i = 0; $i < PasswordResetLinkController::DAILY_OTP_LIMIT; $i++) {
            RateLimiter::hit($dailyKey, PasswordResetLinkController::DAILY_OTP_WINDOW_SECONDS);
        }

        $resendResponse = $this->from('/forgot-password/otp')->post('/forgot-password/otp/resend', [
            'email' => $user->email,
        ]);
        $resendResponse->assertSessionHasErrors([
            'resend' => 'Batas maksimal pengiriman OTP (5 kali) telah tercapai. Bisa dicoba kembali setelah 24 jam.',
        ]);

        $forgotResponse = $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ]);
        $forgotResponse->assertSessionHasErrors([
            'email' => 'Batas maksimal pengiriman OTP (5 kali) telah tercapai. Bisa dicoba kembali setelah 24 jam.',
        ]);

        Notification::assertNothingSent();
    }

    public function test_otp_can_be_resent_after_one_minute(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('1234'),
            'created_at' => now()->subSeconds(61),
        ]);

        $response = $this->post('/forgot-password/otp/resend', [
            'email' => $user->email,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('password.otp', absolute: false));
        Notification::assertSentTo($user, ResetPasswordOtpNotification::class);
    }

    public function test_reset_password_cannot_be_accessed_or_submitted_without_verified_otp(): void
    {
        $user = User::factory()->create();

        $this->get('/reset-password')
            ->assertRedirect(route('password.request', absolute: false));

        $this->post('/reset-password', [
            'email' => $user->email,
            'password' => 'Password1!',
        ])->assertRedirect(route('password.request', absolute: false));
    }

    public function test_otp_verification_and_password_reset_without_confirmation(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notification) use ($user) {
            $verifyResponse = $this->post('/forgot-password/otp', [
                'email' => $user->email,
                'otp' => $notification->otp,
            ]);

            $verifyResponse->assertSessionHasNoErrors();
            $verifyResponse->assertRedirect(route('password.reset', absolute: false));

            $this->get('/reset-password')->assertStatus(200);

            $resetResponse = $this->post('/reset-password', [
                'password' => 'Password1!',
            ]);

            $resetResponse
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success', 'Kata sandi berhasil diperbarui. Silakan masuk.')
                ->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('Password1!', $user->fresh()->password));
            $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

            return true;
        });
    }

    public function test_otp_cannot_be_verified_with_invalid_or_expired_otp(): void
    {
        $user = User::factory()->create();

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('1234'),
            'created_at' => now()->subMinutes(15),
        ]);

        $response = $this->from('/forgot-password/otp')->post('/forgot-password/otp', [
            'email' => $user->email,
            'otp' => '1234',
        ]);

        $response->assertSessionHasErrors(['otp']);
        $this->get('/reset-password')->assertRedirect(route('password.request', absolute: false));
    }
}
