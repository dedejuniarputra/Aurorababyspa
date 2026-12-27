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
                'email' => 'aurorababymomspalampung@gmail.com',
                'password' => 'Aurora#1003.!',
                'role' => User::ROLE_SUPERADMIN,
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
