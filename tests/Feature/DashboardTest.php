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
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($user)->get('/')->assertStatus(200);
        $this->actingAs($admin)->get('/')->assertStatus(200);
        $this->actingAs($superadmin)->get('/')->assertStatus(200);
        $this->actingAs($karyawan)->get('/')->assertStatus(200);
    }

    public function test_guests_are_redirected_to_login_on_role_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/superadmin/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/karyawan/dashboard')->assertRedirect('/login');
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
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();
        $user = User::factory()->create();

        $this->actingAs($superadmin)->get('/superadmin/dashboard')->assertStatus(200);
        $this->actingAs($superadmin)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($superadmin)->get('/karyawan/dashboard')->assertForbidden();
        $this->actingAs($superadmin)->get('/dashboard')->assertForbidden();

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/karyawan/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();

        $this->actingAs($karyawan)->get('/karyawan/dashboard')->assertStatus(200);
        $this->actingAs($karyawan)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($karyawan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($karyawan)->get('/dashboard')->assertForbidden();

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
        $this->actingAs($user)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/karyawan/dashboard')->assertForbidden();
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/login')
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_authenticated_superadmin_and_karyawan_visiting_login_redirect_to_their_dashboards(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($superadmin)->get('/login')
            ->assertRedirect(route('superadmin.dashboard', absolute: false));

        $this->actingAs($karyawan)->get('/login')
            ->assertRedirect(route('karyawan.dashboard', absolute: false));
    }

    public function test_pwa_manifest_and_start_url_are_scoped_to_authenticated_app_pages(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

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

        $this->actingAs($superadmin)->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($karyawan)->get('/karyawan/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($user)->get('/app')->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/app')->assertRedirect('/admin/dashboard');
        $this->actingAs($superadmin)->get('/app')->assertRedirect('/superadmin/dashboard');
        $this->actingAs($karyawan)->get('/app')->assertRedirect('/karyawan/dashboard');
    }

    public function test_admin_pages_render_admin_inertia_components_for_admin_only(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($superadmin)->get('/superadmin/dashboard')
            ->assertInertia(fn ($page) => $page->component('Admin/Dashboard'));

        $this->actingAs($karyawan)->get('/karyawan/dashboard')
            ->assertInertia(fn ($page) => $page->component('Admin/Dashboard'));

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
            ->assertInertia(fn ($page) => $page->component('User/Home'));

        $this->actingAs($user)->get('/user/layanan')
            ->assertInertia(fn ($page) => $page->component('User/Layanan'));

        $this->actingAs($user)->get('/user/booking?treatment=baby-massage')
            ->assertInertia(fn ($page) => $page
                ->component('User/Booking')
                ->where('treatmentId', 'baby-massage'));

        $this->actingAs($user)->get('/user/riwayat')
            ->assertInertia(fn ($page) => $page->component('User/Riwayat'));

        $this->actingAs($user)->get('/user/profile')
            ->assertInertia(fn ($page) => $page->component('User/Profile'));

        $this->actingAs($admin)->get('/user/layanan')->assertForbidden();
        $this->actingAs($admin)->get('/user/booking')->assertForbidden();
        $this->actingAs($admin)->get('/user/riwayat')->assertForbidden();
        $this->actingAs($admin)->get('/user/profile')->assertForbidden();
    }

    public function test_user_can_submit_booking_and_view_receipt_on_riwayat(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/user/booking', [
            'booking_code' => 'TRS-992',
            'treatments' => [
                [
                    'id' => 'baby-swim-spa',
                    'title' => 'Baby Swim & Spa',
                    'price_amount' => 150000,
                    'duration' => '60 Menit',
                ],
            ],
            'visit_date' => now()->addDays(2)->toDateString(),
            'visit_time' => '09:00',
            'notes' => 'Anak susah tidur',
            'voucher_code' => 'AURORA10',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ]);

        $response->assertRedirect(route('user.riwayat'));

        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'booking_code' => 'TRS-992',
            'subtotal_amount' => 150000,
            'discount_amount' => 15000,
            'tax_amount' => 6750,
            'total_amount' => 141750,
            'paid_amount' => 50000,
            'remaining_amount' => 91750,
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get('/user/riwayat')
            ->assertInertia(fn ($page) => $page
                ->component('User/Riwayat')
                ->has('bookings', 1)
                ->where('bookings.0.booking_code', 'TRS-992')
                ->where('bookings.0.status', 'pending'));
    }
}
