<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_domain_renders_landingpage_first(): void
    {
        $this->get('/')->assertStatus(200);
    }

    public function test_home_domain_exposes_role_dashboard_url_when_authenticated(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/')->assertStatus(200);
        $this->actingAs($admin)->get('/')->assertStatus(200);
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

    public function test_pwa_manifest_and_start_url_are_scoped_to_authenticated_app_pages(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('manifest.webmanifest');

        $this->get('/app')->assertRedirect('/login');

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertDontSee('manifest.webmanifest');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($user)->get('/app')->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/app')->assertRedirect('/admin/dashboard');
    }

    public function test_admin_pages_render_admin_inertia_components_for_admin_only(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page->component('Admin/Dashboard'));

        $this->actingAs($admin)->get('/admin/layanan')
            ->assertInertia(fn ($page) => $page->component('Admin/Placeholder')->where('title', 'Manajemen Layanan'));

        $this->actingAs($admin)->get('/admin/users')
            ->assertInertia(fn ($page) => $page->component('Admin/Placeholder')->where('title', 'Manajemen User'));

        $this->actingAs($user)->get('/admin/layanan')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_user_pages_render_user_inertia_components_for_user_only(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertInertia(fn ($page) => $page->component('User/Dashboard'));

        $this->actingAs($user)->get('/user/layanan')
            ->assertInertia(fn ($page) => $page->component('User/Dashboard')->where('title', 'Layanan'));

        $this->actingAs($user)->get('/user/riwayat')
            ->assertInertia(fn ($page) => $page->component('User/Placeholder')->where('title', 'Riwayat'));

        $this->actingAs($user)->get('/user/profile')
            ->assertInertia(fn ($page) => $page->component('User/Placeholder')->where('title', 'Profile'));

        $this->actingAs($admin)->get('/user/layanan')->assertForbidden();
        $this->actingAs($admin)->get('/user/riwayat')->assertForbidden();
        $this->actingAs($admin)->get('/user/profile')->assertForbidden();
    }
}
