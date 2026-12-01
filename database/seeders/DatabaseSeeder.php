<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin Aurora',
                'email' => 'admin@aurorababyspa.com',
                'password' => 'Admin123!',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'User Aurora',
                'email' => 'user@aurorababyspa.com',
                'password' => 'User123!',
                'role' => User::ROLE_USER,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);
            $user->name = $account['name'];
            $user->password = Hash::make($account['password']);
            $user->role = $account['role'];
            $user->email_verified_at ??= now();
            $user->save();
        }
    }
}
