<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@losode.test'],
            ['name' => 'Platform Admin', 'password' => 'Password123', 'role' => User::ROLE_ADMIN]
        );

        User::query()->updateOrCreate(
            ['email' => 'vendor1@example.com'],
            ['name' => 'Vendor One', 'password' => 'password', 'role' => User::ROLE_VENDOR]
        );

        User::query()->updateOrCreate(
            ['email' => 'vendor2@example.com'],
            ['name' => 'Vendor Two', 'password' => 'password', 'role' => User::ROLE_VENDOR]
        );
    }
}
