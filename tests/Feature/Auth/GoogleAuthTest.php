<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_callback_creates_user_with_user_role(): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-123');
        $googleUser->shouldReceive('getEmail')->andReturn('Baru@Example.com');
        $googleUser->shouldReceive('getName')->andReturn('Pengguna Google');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/baru-avatar');
        $googleUser->user = ['email_verified' => true];

        Socialite::shouldReceive('driver->user')->once()->andReturn($googleUser);

        $response = $this->get('/auth/google/callback');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.com',
            'google_id' => 'google-123',
            'avatar' => 'https://lh3.googleusercontent.com/a/baru-avatar',
            'role' => User::ROLE_USER,
        ]);
        $response->assertRedirect(route('user.home', absolute: false));
    }

    public function test_google_callback_links_existing_admin_without_changing_role(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn('google-admin-1');
        $googleUser->shouldReceive('getEmail')->andReturn('admin@example.com');
        $googleUser->shouldReceive('getName')->andReturn('Admin');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/admin-avatar');
        $googleUser->user = ['email_verified' => true];

        Socialite::shouldReceive('driver->user')->once()->andReturn($googleUser);

        $response = $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'google_id' => 'google-admin-1',
            'avatar' => 'https://lh3.googleusercontent.com/a/admin-avatar',
            'role' => User::ROLE_ADMIN,
        ]);
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }
}

