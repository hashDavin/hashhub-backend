<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'team_member')->update(['role' => 'user']);

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(191) NOT NULL DEFAULT 'user'");
        }
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'user')->update(['role' => 'team_member']);

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(191) NOT NULL DEFAULT 'team_member'");
        }
    }
};
