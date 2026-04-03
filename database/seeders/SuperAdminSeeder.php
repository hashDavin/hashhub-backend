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
            ['email' => 'admin@hashhub.com'],
            [
                'name' => 'Admin',
                'password' => 'Admin@123',
                'role' => 'super_admin',
            ],
        );
    }
}
