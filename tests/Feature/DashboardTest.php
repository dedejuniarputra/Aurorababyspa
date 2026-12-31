<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        $this->get('/user/home')->assertRedirect('/login');
        $this->get('/superadmin/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/karyawan/home')->assertRedirect('/login');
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
        $this->actingAs($superadmin)->get('/karyawan/home')->assertForbidden();
        $this->actingAs($superadmin)->get('/user/home')->assertForbidden();

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/karyawan/home')->assertForbidden();
        $this->actingAs($admin)->get('/user/home')->assertForbidden();

        $this->actingAs($karyawan)->get('/karyawan/home')->assertStatus(200);
        $this->actingAs($karyawan)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($karyawan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($karyawan)->get('/user/home')->assertForbidden();

        $this->actingAs($user)->get('/user/home')->assertStatus(200);
        $this->actingAs($user)->get('/superadmin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/karyawan/home')->assertForbidden();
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
            ->assertRedirect(route('karyawan.home', absolute: false));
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

        $this->actingAs($user)->get('/user/home')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($superadmin)->get('/superadmin/dashboard')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($karyawan)->get('/karyawan/home')
            ->assertOk()
            ->assertSee('manifest.webmanifest');

        $this->actingAs($user)->get('/app')->assertRedirect('/user/home');
        $this->actingAs($admin)->get('/app')->assertRedirect('/admin/dashboard');
        $this->actingAs($superadmin)->get('/app')->assertRedirect('/superadmin/dashboard');
        $this->actingAs($karyawan)->get('/app')->assertRedirect('/karyawan/home');
    }

    public function test_admin_pages_render_admin_inertia_components_for_admin_only(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $this->actingAs($superadmin)->get('/superadmin/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Dashboard')
                ->has('stats.monthlyRevenue')
                ->has('stats.totalUsers')
                ->has('stats.pendingBookings')
                ->has('stats.todayBookings'));

        $this->actingAs($karyawan)->get('/karyawan/home')
            ->assertInertia(fn ($page) => $page
                ->component('Karyawan/Home')
                ->has('todaySchedulesCount')
                ->has('commissionSummary'));

        $this->actingAs($karyawan)->get('/karyawan/jadwal')
            ->assertInertia(fn ($page) => $page->component('Karyawan/Jadwal'));

        $this->actingAs($karyawan)->get('/karyawan/pendapatan')
            ->assertInertia(fn ($page) => $page->component('Karyawan/Pendapatan'));

        $this->actingAs($karyawan)->get('/karyawan/profile')
            ->assertInertia(fn ($page) => $page->component('Karyawan/Profile'));

        $this->actingAs($karyawan)->post('/karyawan/absensi', [
            'action_type' => 'check_in',
            'notes' => 'Hadir shift pagi',
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_attendances', [
            'user_id' => $karyawan->id,
            'status' => 'hadir',
        ]);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Dashboard')
                ->has('stats.monthlyRevenue'));

        $this->actingAs($superadmin)->get('/superadmin/pesanan')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Pesanan')
                ->has('bookings'));

        $this->actingAs($admin)->get('/admin/pesanan')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Pesanan')
                ->has('bookings'));

        $this->actingAs($karyawan)->get('/karyawan/pesanan')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Pesanan')
                ->has('bookings'));

        $this->actingAs($user)->get('/superadmin/pesanan')->assertForbidden();
        $this->actingAs($user)->get('/admin/pesanan')->assertForbidden();
    }

    public function test_user_pages_render_user_inertia_components_for_user_only(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/user/home')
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

    public function test_staff_roles_can_update_booking_status_between_pending_verified_and_cancelled(): void
    {
        $customer = User::factory()->create();
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();

        $booking = Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-777',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '10:00',
            'notes' => 'Test',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 55000,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($customer)
            ->patch("/superadmin/pesanan/{$booking->id}/status", ['status' => 'verified'])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->from('/superadmin/pesanan')
            ->patch("/superadmin/pesanan/{$booking->id}/status", ['status' => 'verified'])
            ->assertRedirect('/superadmin/pesanan');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_VERIFIED, $booking->status);
        $this->assertNotNull($booking->verified_at);

        $this->actingAs($admin)
            ->from('/admin/pesanan')
            ->patch("/admin/pesanan/{$booking->id}/status", ['status' => 'cancelled'])
            ->assertRedirect('/admin/pesanan');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertNull($booking->verified_at);

        $this->actingAs($karyawan)
            ->from('/karyawan/pesanan')
            ->patch("/karyawan/pesanan/{$booking->id}/status", ['status' => 'pending'])
            ->assertRedirect('/karyawan/pesanan');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_PENDING, $booking->status);

        $this->actingAs($superadmin)
            ->patch("/superadmin/pesanan/{$booking->id}/status", ['status' => 'invalid'])
            ->assertSessionHasErrors('status');
    }

    public function test_staff_roles_can_bulk_update_booking_statuses(): void
    {
        $customer = User::factory()->create();
        $superadmin = User::factory()->superadmin()->create();

        $first = Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-801',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '10:00',
            'notes' => 'Test 1',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 55000,
            'status' => Booking::STATUS_PENDING,
        ]);

        $second = Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-802',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDays(2)->toDateString(),
            'visit_time' => '11:00',
            'notes' => 'Test 2',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'lunas',
            'payment_method' => 'qris',
            'paid_amount' => 105000,
            'remaining_amount' => 0,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($customer)
            ->patch('/superadmin/pesanan/bulk-status', ['ids' => [$first->id, $second->id], 'status' => 'verified'])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->from('/superadmin/pesanan')
            ->patch('/superadmin/pesanan/bulk-status', ['ids' => [$first->id, $second->id], 'status' => 'verified'])
            ->assertRedirect('/superadmin/pesanan');

        $this->assertSame(Booking::STATUS_VERIFIED, $first->fresh()->status);
        $this->assertSame(Booking::STATUS_VERIFIED, $second->fresh()->status);
        $this->assertNotNull($first->fresh()->verified_at);
    }

    public function test_superadmin_can_create_user_and_karyawan_and_manage_karyawan_accounts(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $karyawanRole = User::factory()->karyawan()->create();
        $customerRole = User::factory()->create();

        $this->actingAs($admin)->get('/superadmin/akun')->assertForbidden();
        $this->actingAs($karyawanRole)->get('/superadmin/akun')->assertForbidden();
        $this->actingAs($customerRole)->get('/superadmin/akun')->assertForbidden();

        $this->actingAs($superadmin)->get('/superadmin/akun')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/KelolaAkun')
                ->has('accounts', 2));

        $this->actingAs($superadmin)->from('/superadmin/akun')->post('/superadmin/akun', [
            'name' => 'Siti Karyawan',
            'email' => 'siti@example.com',
            'role' => 'karyawan',
            'password' => 'Aurora123!',
            'is_active' => true,
        ])->assertRedirect('/superadmin/akun');

        $this->actingAs($superadmin)->from('/superadmin/akun')->post('/superadmin/akun', [
            'name' => 'Budi Pelanggan',
            'email' => 'budi@example.com',
            'role' => 'user',
            'password' => 'Aurora123!',
            'is_active' => true,
        ])->assertRedirect('/superadmin/akun');

        $employee = User::where('email', 'siti@example.com')->firstOrFail();
        $customer = User::where('email', 'budi@example.com')->firstOrFail();

        $this->assertSame(User::ROLE_KARYAWAN, $employee->role);
        $this->assertTrue($employee->is_active);
        $this->assertNotNull($employee->email_verified_at);

        $this->assertSame(User::ROLE_USER, $customer->role);
        $this->assertTrue($customer->is_active);

        // Superadmin cannot escalate to admin/superadmin via this endpoint.
        $this->actingAs($superadmin)->post('/superadmin/akun', [
            'name' => 'Admin Test',
            'email' => 'admintest@example.com',
            'role' => 'admin',
            'password' => 'Aurora123!',
        ])->assertSessionHasErrors('role');

        $this->actingAs($superadmin)->from('/superadmin/akun')->post('/superadmin/akun', [
            'name' => 'Akun Nonaktif',
            'email' => 'nonaktif@example.com',
            'role' => 'karyawan',
            'password' => 'Aurora123!',
            'is_active' => false,
        ])->assertRedirect('/superadmin/akun');

        $this->post('/login', [
            'email' => 'nonaktif@example.com',
            'password' => 'Aurora123!',
        ])->assertSessionHasErrors('email');

        // Admin account cannot be deleted via this endpoint or bulk delete.
        $this->actingAs($superadmin)->delete("/superadmin/akun/{$admin->id}")->assertNotFound();

        $this->actingAs($customerRole)->delete('/superadmin/akun/bulk-destroy', [
            'ids' => [$employee->id],
        ])->assertForbidden();

        // Bulk delete both karyawan and user accounts, ignoring admin ID if passed.
        $this->actingAs($superadmin)->from('/superadmin/akun')
            ->delete('/superadmin/akun/bulk-destroy', [
                'ids' => [$employee->id, $customer->id, $admin->id],
            ])
            ->assertRedirect('/superadmin/akun');

        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_staff_can_view_rekam_medis_and_send_digital_stamps_to_user_home(): void
    {
        $customer = User::factory()->create([
            'child_name' => 'Baby Faheem',
            'child_birth_date' => '2025-01-10',
            'child_gender' => 'Laki',
        ]);
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->karyawan()->create();

        Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-311',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '09:00',
            'notes' => 'Test 1',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 55000,
            'status' => Booking::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-312',
            'treatments' => [['id' => 'mom-relaxing-massage', 'title' => 'Mom Relaxing Massage', 'price_amount' => 180000, 'duration' => '60 Menit']],
            'visit_date' => now()->addDays(2)->toDateString(),
            'visit_time' => '11:00',
            'notes' => 'Cancelled',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 180000,
            'discount_amount' => 0,
            'tax_amount' => 9000,
            'total_amount' => 189000,
            'payment_type' => 'lunas',
            'payment_method' => 'qris',
            'paid_amount' => 189000,
            'remaining_amount' => 0,
            'status' => Booking::STATUS_CANCELLED,
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-313',
            'treatments' => [['id' => 'baby-swim', 'title' => 'Baby Swim', 'price_amount' => 150000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDays(3)->toDateString(),
            'visit_time' => '13:00',
            'notes' => 'Pending',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 7500,
            'total_amount' => 157500,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 107500,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($customer)->get('/superadmin/rekam-medis')->assertForbidden();

        $this->actingAs($superadmin)->get('/superadmin/rekam-medis')
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/RekamMedis')
                ->where('customers.0.id', $customer->id)
                ->where('customers.0.rm_id', sprintf('001/%s', $customer->created_at->format('Y')))
                ->where('customers.0.orders_count', 1)
                ->where('customers.0.verified_orders_count', 1)
                ->has('customers.0.ordered_services', 1)
                ->where('customers.0.ordered_services.0.title', 'Baby Massage')
                ->where('customers.0.ordered_services.0.count', 1)
                ->where('customers.0.baby_stamps', 0)
                ->where('customers.0.mom_stamps', 0));

        $this->actingAs($admin)->from('/admin/rekam-medis')
            ->post("/admin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'baby'])
            ->assertRedirect('/admin/rekam-medis');

        $this->actingAs($karyawan)->from('/karyawan/rekam-medis')
            ->post("/karyawan/rekam-medis/{$customer->id}/stamp", ['card_type' => 'mom'])
            ->assertRedirect('/karyawan/rekam-medis');

        $this->actingAs($customer)->get('/user/home')
            ->assertInertia(fn ($page) => $page
                ->component('User/Home')
                ->where('babyStamps', 1)
                ->where('momStamps', 1));

        // Reset baby stamp back to 0.
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post("/superadmin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'baby', 'mode' => 'reset'])
            ->assertRedirect('/superadmin/rekam-medis');

        // Send +1 Baby stamp then subtract 1 Baby stamp.
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post("/superadmin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'baby'])
            ->assertRedirect('/superadmin/rekam-medis');
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post("/superadmin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'baby', 'mode' => 'subtract'])
            ->assertRedirect('/superadmin/rekam-medis');
        $this->assertSame(0, $customer->fresh()->baby_stamps);

        // Bulk reset Baby & Mom stamps.
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post("/superadmin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'mom'])
            ->assertRedirect('/superadmin/rekam-medis');
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post('/superadmin/rekam-medis/bulk-stamp', [
                'ids' => [$customer->id],
                'card_type' => 'both',
                'mode' => 'reset',
            ])
            ->assertRedirect('/superadmin/rekam-medis');
        $this->assertSame(0, $customer->fresh()->mom_stamps);

        // Re-add +1 Mom before bulk test below so mom_stamps assertions remain aligned.
        $this->actingAs($karyawan)->from('/karyawan/rekam-medis')
            ->post("/karyawan/rekam-medis/{$customer->id}/stamp", ['card_type' => 'mom'])
            ->assertRedirect('/karyawan/rekam-medis');

        // Bulk send +1 Mom stamp.
        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post('/superadmin/rekam-medis/bulk-stamp', [
                'ids' => [$customer->id],
                'card_type' => 'mom',
            ])
            ->assertRedirect('/superadmin/rekam-medis');

        $this->assertSame(0, $customer->fresh()->baby_stamps);
        $this->assertSame(2, $customer->fresh()->mom_stamps);

        // Auto-reset Baby and Mom independently when already at 10/10.
        $customer->update(['baby_stamps' => 10, 'mom_stamps' => 10]);

        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post("/superadmin/rekam-medis/{$customer->id}/stamp", ['card_type' => 'baby'])
            ->assertRedirect('/superadmin/rekam-medis');

        $this->assertSame(0, $customer->fresh()->baby_stamps);
        $this->assertSame(10, $customer->fresh()->mom_stamps);

        $this->actingAs($superadmin)->from('/superadmin/rekam-medis')
            ->post('/superadmin/rekam-medis/bulk-stamp', [
                'ids' => [$customer->id],
                'card_type' => 'mom',
            ])
            ->assertRedirect('/superadmin/rekam-medis');

        $this->assertSame(0, $customer->fresh()->mom_stamps);
    }

    public function test_booking_slots_reflect_real_time_availability_and_prevent_overbooking(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $visitDate = now()->addDays(2)->toDateString();

        Booking::create([
            'user_id' => $otherCustomer->id,
            'booking_code' => 'TRS-601',
            'treatments' => [['id' => 'baby-swim-spa', 'title' => 'Baby Swim & Spa', 'price_amount' => 150000, 'duration' => '60 Menit']],
            'visit_date' => $visitDate,
            'visit_time' => '19:00',
            'notes' => 'Slot 1',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 7500,
            'total_amount' => 157500,
            'payment_type' => 'lunas',
            'payment_method' => 'qris',
            'paid_amount' => 157500,
            'remaining_amount' => 0,
            'status' => Booking::STATUS_PENDING,
        ]);

        // Cancelled booking must not reduce remaining slots.
        Booking::create([
            'user_id' => $otherCustomer->id,
            'booking_code' => 'TRS-602',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => $visitDate,
            'visit_time' => '19:00',
            'notes' => 'Cancelled slot',
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 55000,
            'status' => Booking::STATUS_CANCELLED,
        ]);

        $slotKey = "{$visitDate}|19:00";

        $this->actingAs($customer)->get('/user/booking')
            ->assertInertia(fn ($page) => $page
                ->component('User/Booking')
                ->where("bookedSlots.{$slotKey}", 1)
                ->where('maxSlotsPerTime', Booking::MAX_SLOTS_PER_TIME));

        $this->actingAs($customer)->getJson('/user/booking/slots')
            ->assertOk()
            ->assertJsonPath("bookedSlots.{$slotKey}", 1)
            ->assertJsonPath('maxSlotsPerTime', Booking::MAX_SLOTS_PER_TIME);

        $payload = [
            'booking_code' => 'TRS-603',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => $visitDate,
            'visit_time' => '19:00',
            'notes' => 'Slot 2',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ];

        // 2nd booking succeeds (fills 2/2).
        $this->actingAs($customer)->post('/user/booking', $payload)
            ->assertRedirect(route('user.riwayat'));

        // 3rd booking for same slot is rejected.
        $this->actingAs($otherCustomer)->post('/user/booking', array_merge($payload, ['booking_code' => 'TRS-604']))
            ->assertSessionHasErrors('visit_time');
    }

    public function test_staff_can_manage_treatments_and_images_for_user_catalog(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($customer)->get('/superadmin/layanan')->assertForbidden();

        $this->actingAs($admin)->get('/admin/layanan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('SuperAdmin/KelolaLayanan'));

        $this->actingAs($superadmin)->get('/superadmin/layanan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('SuperAdmin/KelolaLayanan'));

        $image = UploadedFile::fake()->image('spa.jpg', 480, 240);

        $this->actingAs($superadmin)->post('/superadmin/layanan', [
            'title' => 'Baby Aromatherapy Spa',
            'description' => 'Terapi relaksasi lembut dengan minyak aromaterapi aman untuk bayi.',
            'price_amount' => 175000,
            'duration_minutes' => 50,
            'category' => 'baby',
            'age_groups' => ['0-12m'],
            'age_label' => '0 - 12 Bulan',
            'benefits' => ['Tidur lebih nyenyak', 'Relaksasi otot bayi'],
            'is_active' => true,
            'image' => $image,
        ])->assertRedirect();

        $treatment = Treatment::where('title', 'Baby Aromatherapy Spa')->firstOrFail();
        $this->assertNotNull($treatment->image_path);
        $this->assertFileExists(public_path($treatment->image_path));

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('treatments', fn ($items) => collect($items)->contains('db_id', $treatment->id)));

        $this->actingAs($customer)->get('/user/layanan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('treatments', fn ($items) => collect($items)->contains('db_id', $treatment->id)));

        $this->actingAs($customer)->get('/user/booking')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('treatments', fn ($items) => collect($items)->contains('db_id', $treatment->id)));

        $this->actingAs($superadmin)->post("/superadmin/layanan/{$treatment->id}", [
            'title' => 'Baby Aromatherapy Spa Plus',
            'description' => 'Terapi relaksasi lembut yang diperbarui.',
            'price_amount' => 195000,
            'duration_minutes' => 60,
            'category' => 'baby',
            'age_groups' => ['0-12m', '1-3y'],
            'age_label' => '0 - 3 Tahun',
            'benefits' => ['Tidur lebih nyenyak', 'Relaksasi menyeluruh'],
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('treatments', [
            'id' => $treatment->id,
            'title' => 'Baby Aromatherapy Spa Plus',
            'price_amount' => 195000,
            'duration_minutes' => 60,
        ]);

        $uploadedFilePath = public_path($treatment->fresh()->image_path);

        $this->actingAs($superadmin)->delete("/superadmin/layanan/{$treatment->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('treatments', ['id' => $treatment->id]);
        $this->assertFileDoesNotExist($uploadedFilePath);

        $first = Treatment::create([
            'slug' => 'paket-hemat-1',
            'title' => 'Paket Hemat 1',
            'description' => 'Deskripsi singkat',
            'price_amount' => 110000,
            'duration_minutes' => 45,
            'category' => 'Home Care',
            'age_groups' => ['0 - 6 Bulan'],
            'age_label' => '0 - 6 Bulan',
            'benefits' => ['Manfaat 1'],
            'is_active' => true,
            'sort_order' => 99,
        ]);

        $second = Treatment::create([
            'slug' => 'paket-hemat-2',
            'title' => 'Paket Hemat 2',
            'description' => 'Deskripsi singkat',
            'price_amount' => 120000,
            'duration_minutes' => 45,
            'category' => 'Home Care',
            'age_groups' => ['0 - 6 Bulan'],
            'age_label' => '0 - 6 Bulan',
            'benefits' => ['Manfaat 2'],
            'is_active' => true,
            'sort_order' => 100,
        ]);

        $this->actingAs($superadmin)->delete('/superadmin/layanan/bulk-destroy', [
            'ids' => [$first->id, $second->id],
        ])->assertRedirect();

        $this->assertDatabaseMissing('treatments', ['id' => $first->id]);
        $this->assertDatabaseMissing('treatments', ['id' => $second->id]);
    }

    public function test_dashboard_provides_daily_chart_pending_notifications_and_today_schedule(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $customer = User::factory()->create([
            'name' => 'Bunda Rani',
            'child_name' => 'Alya',
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-701',
            'treatments' => [
                ['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit'],
            ],
            'visit_date' => now()->toDateString(),
            'visit_time' => '09:00',
            'notes' => null,
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 100000,
            'payment_type' => 'lunas',
            'payment_method' => 'qris',
            'paid_amount' => 100000,
            'remaining_amount' => 0,
            'status' => Booking::STATUS_VERIFIED,
        ]);

        Booking::create([
            'user_id' => $customer->id,
            'booking_code' => 'TRS-702',
            'treatments' => [
                ['id' => 'baby-swim-spa', 'title' => 'Baby Swim & Spa', 'price_amount' => 150000, 'duration' => '60 Menit'],
            ],
            'visit_date' => now()->addDay()->toDateString(),
            'visit_time' => '10:00',
            'notes' => null,
            'voucher_code' => null,
            'discount_percent' => 0,
            'subtotal_amount' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 150000,
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'paid_amount' => 50000,
            'remaining_amount' => 100000,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($superadmin)->get('/superadmin/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/Dashboard')
                ->has('dailyOrdersChart.points', 7)
                ->where('dailyOrdersChart.currentTotal', 2)
                ->where('dailyOrdersChart.points.6.orderCodes.0', 'TRS-701')
                ->where('dailyOrdersChart.points.6.verifiedCount', 1)
                ->where('dailyOrdersChart.points.6.pendingCount', 1)
                ->where('dailyOrdersChart.points.6.revenue', 100000)
                ->has('pendingOrders', 1)
                ->where('pendingOrders.0.booking_code', 'TRS-702')
                ->has('todaySchedule', 1));
    }

    public function test_superadmin_can_customize_booking_schedule_and_user_booking_respects_it(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $this->actingAs($admin)->patch('/superadmin/pesanan/schedule', [
            'start_hour' => 10,
            'end_hour' => 18,
            'disabled_hours' => [12],
            'max_slots_per_time' => 3,
        ])->assertForbidden();

        $this->actingAs($superadmin)->patch('/superadmin/pesanan/schedule', [
            'start_hour' => 10,
            'end_hour' => 18,
            'disabled_hours' => [12],
            'max_slots_per_time' => 3,
        ])->assertRedirect();

        $this->actingAs($customer)->getJson('/user/booking/slots')
            ->assertOk()
            ->assertJsonPath('maxSlotsPerTime', 3)
            ->assertJsonPath('bookingSchedule.range_label', '10:00 - 18:00');

        $payload = [
            'booking_code' => 'TRS-801',
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDays(2)->toDateString(),
            'visit_time' => '12:00',
            'notes' => 'Blocked hour test',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ];

        $this->actingAs($customer)->post('/user/booking', $payload)
            ->assertSessionHasErrors('visit_time');

        $this->actingAs($customer)->post('/user/booking', array_merge($payload, [
            'booking_code' => 'TRS-802',
            'visit_time' => '18:00',
        ]))->assertRedirect(route('user.riwayat'));
    }

    public function test_superadmin_can_manage_kelola_jadwal_and_create_offline_bookings(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['name' => 'Bunda Dina', 'child_name' => 'Zayn']);
        $treatment = Treatment::firstOrFail();

        $this->actingAs($admin)->get('/superadmin/jadwal')->assertForbidden();
        $this->actingAs($customer)->get('/superadmin/jadwal')->assertForbidden();

        $this->actingAs($superadmin)->get('/superadmin/jadwal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/KelolaJadwal')
                ->where('bookingSchedule.range_label', '09:00 - 20:00'));

        $visitDate = now()->addDays(3)->toDateString();

        // Offline booking for existing user account.
        $this->actingAs($superadmin)->post('/superadmin/jadwal/offline-booking', [
            'customer_mode' => 'existing',
            'user_id' => $customer->id,
            'treatment_ids' => [$treatment->id],
            'visit_date' => $visitDate,
            'visit_time' => '14:00',
            'payment_type' => 'lunas',
            'payment_method' => 'cash',
            'status' => Booking::STATUS_VERIFIED,
            'notes' => 'Datang langsung',
        ])->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'visit_date' => $visitDate,
            'visit_time' => '14:00',
            'payment_method' => 'cash',
            'status' => Booking::STATUS_VERIFIED,
        ]);

        // Offline booking for new walk-in customer creates active user + booking.
        $this->actingAs($superadmin)->post('/superadmin/jadwal/offline-booking', [
            'customer_mode' => 'new',
            'customer_name' => 'Bunda Walkin',
            'phone' => '081234567890',
            'child_name' => 'Rayyan',
            'child_birth_date' => now()->subYears(2)->toDateString(),
            'child_gender' => 'Laki',
            'treatment_ids' => [$treatment->id],
            'visit_date' => $visitDate,
            'visit_time' => '14:00',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
            'status' => Booking::STATUS_PENDING,
        ])->assertRedirect();

        $walkInUser = User::where('name', 'Bunda Walkin')->firstOrFail();
        $this->assertSame('Rayyan', $walkInUser->child_name);
        $this->assertDatabaseHas('bookings', [
            'user_id' => $walkInUser->id,
            'visit_date' => $visitDate,
            'visit_time' => '14:00',
        ]);

        // 3rd offline booking on full slot (2/2) must be rejected.
        $this->actingAs($superadmin)->post('/superadmin/jadwal/offline-booking', [
            'customer_mode' => 'existing',
            'user_id' => $customer->id,
            'treatment_ids' => [$treatment->id],
            'visit_date' => $visitDate,
            'visit_time' => '14:00',
            'payment_type' => 'lunas',
            'payment_method' => 'cash',
            'status' => Booking::STATUS_VERIFIED,
        ])->assertSessionHasErrors('visit_time');
    }

    public function test_superadmin_can_close_specific_dates_and_hours_in_schedule(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $customer = User::factory()->create();
        $treatment = Treatment::firstOrFail();

        $holidayDate = now()->addDays(5)->toDateString();
        $partialClosedDate = now()->addDays(6)->toDateString();

        $this->actingAs($superadmin)->patch('/superadmin/jadwal/schedule', [
            'start_hour' => 9,
            'end_hour' => 20,
            'disabled_hours' => [],
            'max_slots_per_time' => 2,
            'date_overrides' => [
                $holidayDate => ['closed' => true, 'disabled_hours' => []],
                $partialClosedDate => ['closed' => false, 'disabled_hours' => [12, 13]],
            ],
        ])->assertRedirect();

        $this->actingAs($customer)->getJson('/user/booking/slots')
            ->assertOk()
            ->assertJsonPath("bookingSchedule.date_overrides.{$holidayDate}.closed", true)
            ->assertJsonPath("bookingSchedule.date_overrides.{$partialClosedDate}.disabled_hours", [12, 13]);

        // Booking on a full-day holiday fails for both user and superadmin.
        $this->actingAs($customer)->post('/user/booking', [
            'booking_code' => 'TRS-901',
            'treatments' => [['id' => $treatment->slug, 'title' => $treatment->title, 'price_amount' => $treatment->price_amount, 'duration' => "{$treatment->duration_minutes} Menit"]],
            'visit_date' => $holidayDate,
            'visit_time' => '10:00',
            'notes' => 'Holiday test',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ])->assertSessionHasErrors('visit_time');

        $this->actingAs($superadmin)->post('/superadmin/jadwal/offline-booking', [
            'customer_mode' => 'existing',
            'user_id' => $customer->id,
            'treatment_ids' => [$treatment->id],
            'visit_date' => $holidayDate,
            'visit_time' => '10:00',
            'payment_type' => 'lunas',
            'payment_method' => 'cash',
            'status' => Booking::STATUS_VERIFIED,
        ])->assertSessionHasErrors('visit_time');

        // Booking on closed hour on partialClosedDate fails, while open hour succeeds.
        $this->actingAs($customer)->post('/user/booking', [
            'booking_code' => 'TRS-902',
            'treatments' => [['id' => $treatment->slug, 'title' => $treatment->title, 'price_amount' => $treatment->price_amount, 'duration' => "{$treatment->duration_minutes} Menit"]],
            'visit_date' => $partialClosedDate,
            'visit_time' => '12:00',
            'notes' => 'Closed hour test',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ])->assertSessionHasErrors('visit_time');

        $this->actingAs($customer)->post('/user/booking', [
            'booking_code' => 'TRS-903',
            'treatments' => [['id' => $treatment->slug, 'title' => $treatment->title, 'price_amount' => $treatment->price_amount, 'duration' => "{$treatment->duration_minutes} Menit"]],
            'visit_date' => $partialClosedDate,
            'visit_time' => '10:00',
            'notes' => 'Open hour test',
            'payment_type' => 'dp',
            'payment_method' => 'bri',
        ])->assertRedirect(route('user.riwayat'));
    }

    public function test_staff_can_permanently_delete_single_and_bulk_bookings(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        $createBooking = fn (string $code, string $status): Booking => $customer->bookings()->create([
            'booking_code' => $code,
            'treatments' => [['id' => 'baby-massage', 'title' => 'Baby Massage', 'price_amount' => 100000, 'duration' => '45 Menit']],
            'visit_date' => now()->addDays(2)->toDateString(),
            'visit_time' => '10:00',
            'notes' => 'Delete test',
            'subtotal_amount' => 100000,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'tax_amount' => 5000,
            'total_amount' => 105000,
            'payment_type' => 'lunas',
            'payment_method' => 'bri',
            'paid_amount' => 105000,
            'remaining_amount' => 0,
            'status' => $status,
        ]);

        $first = $createBooking('TRS-951', Booking::STATUS_CANCELLED);
        $second = $createBooking('TRS-952', Booking::STATUS_PENDING);
        $third = $createBooking('TRS-953', Booking::STATUS_VERIFIED);

        $this->actingAs($customer)->delete("/superadmin/pesanan/{$first->id}")->assertForbidden();

        $this->actingAs($superadmin)->delete("/superadmin/pesanan/{$first->id}")->assertRedirect();
        $this->assertDatabaseMissing('bookings', ['id' => $first->id]);

        $this->actingAs($admin)->delete('/admin/pesanan/bulk-destroy', [
            'ids' => [$second->id, $third->id],
        ])->assertRedirect();

        $this->assertDatabaseMissing('bookings', ['id' => $second->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $third->id]);
    }

    public function test_superadmin_can_manage_employee_attendance_and_commissions(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create(['name' => 'Terapis Sinta']);
        $date = now()->toDateString();

        $this->actingAs($admin)->get('/superadmin/karyawan/absensi')->assertForbidden();
        $this->actingAs($admin)->get('/superadmin/karyawan/komisi')->assertForbidden();

        $this->actingAs($superadmin)->get('/superadmin/karyawan/absensi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('SuperAdmin/AbsensiKaryawan')
                ->where('employees.0.id', $employee->id));

        $this->actingAs($superadmin)->post('/superadmin/karyawan/absensi', [
            'user_id' => $employee->id,
            'attendance_date' => $date,
            'status' => 'hadir',
            'check_in_time' => '09:00',
            'check_out_time' => '17:00',
            'notes' => 'Shift pagi',
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_attendances', [
            'user_id' => $employee->id,
            'attendance_date' => $date,
            'status' => 'hadir',
        ]);

        $this->actingAs($superadmin)->get('/superadmin/karyawan/komisi')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('SuperAdmin/KomisiKaryawan'));

        $this->actingAs($superadmin)->post('/superadmin/karyawan/komisi', [
            'user_id' => $employee->id,
            'commission_date' => $date,
            'service_name' => 'Baby Swim & Spa',
            'service_amount' => 150000,
            'commission_rate' => 10,
            'status' => 'pending',
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_commissions', [
            'user_id' => $employee->id,
            'service_name' => 'Baby Swim & Spa',
            'commission_amount' => 15000,
            'status' => 'pending',
        ]);
    }
}
