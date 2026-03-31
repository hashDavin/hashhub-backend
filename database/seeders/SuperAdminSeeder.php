<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'superadmin@hashhub.com'],
            [
                'name' => 'HashHub Super Admin',
                'password' => 'SuperAdmin@123',
                'role' => 'super_admin',
            ]
        );
    }
}
