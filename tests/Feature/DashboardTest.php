<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_domain_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_home_domain_redirects_authenticated_users_by_role(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/')
            ->assertRedirect(route('dashboard', absolute: false));

        $this->actingAs($admin)->get('/')
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_guests_are_redirected_to_login_on_role_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_repeated_unauthenticated_probes_return_403_error_page(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->get('/admin/dashboard')->assertRedirect('/login');
        }

        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_role_based_access_control_is_enforced(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/login')
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }
}
