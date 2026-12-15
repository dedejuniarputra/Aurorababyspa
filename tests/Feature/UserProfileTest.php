<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_profile_page_renders_for_user_and_forbids_admin(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->get('/user/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('User/Profile'));

        $this->actingAs($admin)->get('/user/profile')->assertForbidden();
        $this->actingAs($admin)->post('/user/profile', ['name' => 'Admin'])->assertForbidden();
    }

    public function test_user_can_update_parent_and_child_profile_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/user/profile', [
            'name' => 'Bunda Aurora',
            'phone' => '081234567890',
            'child_name' => 'Baby Kenzo',
            'child_birth_date' => '2025-05-12',
            'child_gender' => 'Laki',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/user/profile');

        $user->refresh();

        $this->assertSame('Bunda Aurora', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame('Baby Kenzo', $user->child_name);
        $this->assertSame('2025-05-12', $user->child_birth_date?->format('Y-m-d'));
        $this->assertSame('Laki', $user->child_gender);
    }

    public function test_user_can_upload_and_remove_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $payload = [
            'name' => $user->name,
            'phone' => '081234567890',
            'child_name' => 'Baby Kenzo',
            'child_birth_date' => '2025-05-12',
            'child_gender' => 'Laki',
        ];

        $this->actingAs($user)->post('/user/profile', [
            ...$payload,
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect('/user/profile');

        $user->refresh();
        $this->assertNotNull($user->avatar);
        $this->assertStringStartsWith('/storage/avatars/', $user->avatar);

        $storedPath = str_replace('/storage/', '', $user->avatar);
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($user)->post('/user/profile', [
            ...$payload,
            'remove_avatar' => true,
        ])->assertSessionHasNoErrors()->assertRedirect('/user/profile');

        $this->assertNull($user->refresh()->avatar);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_profile_validation_rejects_invalid_birth_date_gender_and_avatar(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/user/profile')->post('/user/profile', [
            'name' => 'Bunda Aurora',
            'phone' => '081234567890',
            'child_name' => 'Baby Kenzo',
            'child_birth_date' => now()->addDay()->format('Y-m-d'),
            'child_gender' => 'Lainnya',
            'avatar' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect('/user/profile')
            ->assertSessionHasErrors(['child_birth_date', 'child_gender', 'avatar']);
    }

    public function test_avatar_larger_than_1_mb_fails_validation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/user/profile')->post('/user/profile', [
            'name' => $user->name,
            'phone' => '081234567890',
            'child_name' => 'Baby Kenzo',
            'child_birth_date' => '2025-05-12',
            'child_gender' => 'Laki',
            'avatar' => UploadedFile::fake()->image('large.jpg')->size(1500),
        ]);

        $response->assertRedirect('/user/profile')
            ->assertSessionHasErrors('avatar');
    }

    public function test_required_profile_fields_must_be_provided(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/user/profile')->post('/user/profile', []);

        $response->assertRedirect('/user/profile')
            ->assertSessionHasErrors(['name', 'phone', 'child_name', 'child_birth_date', 'child_gender']);
    }

    public function test_child_birth_date_older_than_8_years_fails_validation(): void
    {
        $user = User::factory()->create();
        $payload = [
            'name' => 'Ibu Aurora',
            'phone' => '081234567890',
            'child_name' => 'Aurel',
            'child_gender' => 'Perempuan',
        ];

        $tooOld = $this->actingAs($user)->from('/user/profile')->post('/user/profile', [
            ...$payload,
            'child_birth_date' => now()->subYearsNoOverflow(8)->subDay()->format('Y-m-d'),
        ]);

        $tooOld->assertRedirect('/user/profile')->assertSessionHasErrors(['child_birth_date']);

        $validBoundary = $this->actingAs($user)->from('/user/profile')->post('/user/profile', [
            ...$payload,
            'child_birth_date' => now()->subYearsNoOverflow(8)->format('Y-m-d'),
        ]);

        $validBoundary->assertRedirect('/user/profile')->assertSessionHasNoErrors();
    }
}

