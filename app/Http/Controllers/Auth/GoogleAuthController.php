<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the OAuth callback from Google and authenticate or register the user.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', 'Gagal masuk dengan Google. Silakan coba lagi.');
        }

        $rawUser = property_exists($googleUser, 'user') && is_array($googleUser->user)
            ? $googleUser->user
            : [];
        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();

        if (! is_string($email) || $email === '' || ! is_string($googleId) || $googleId === '' || ($rawUser['email_verified'] ?? true) === false) {
            return redirect()->route('login')
                ->with('error', 'Akun Google tidak memiliki email terverifikasi.');
        }

        $normalizedEmail = Str::lower(trim($email));
        $googleAvatar = $googleUser->getAvatar();
        $avatarUrl = is_string($googleAvatar) && $googleAvatar !== '' ? $googleAvatar : null;

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $normalizedEmail)
            ->first();

        if ($user) {
            // Link google_id lazily and sync Google profile avatar while preserving existing role.
            $dirty = false;
            if ($user->google_id === null) {
                $user->google_id = $googleId;
                $user->email_verified_at ??= now();
                $dirty = true;
            }
            if ($avatarUrl !== null && $user->getRawOriginal('avatar') !== $avatarUrl) {
                $user->avatar = $avatarUrl;
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }
        } else {
            $user = new User([
                'name' => $googleUser->getName() ?: Str::before($normalizedEmail, '@'),
                'email' => $normalizedEmail,
                'password' => null,
            ]);
            $user->google_id = $googleId;
            $user->avatar = $avatarUrl;
            $user->role = User::ROLE_USER;
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user);
        $request->session()->regenerate();
        RateLimiter::clear('guest-route-probe:'.$request->ip());

        return redirect()->intended($user->dashboardUrl())
            ->with('success', 'Login berhasil. Selamat datang!');
    }
}

