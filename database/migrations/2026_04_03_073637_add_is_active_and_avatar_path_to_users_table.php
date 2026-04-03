<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $addIsActive = ! Schema::hasColumn('users', 'is_active');
        $addAvatarPath = ! Schema::hasColumn('users', 'avatar_path');
        if (! $addIsActive && ! $addAvatarPath) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($addIsActive, $addAvatarPath) {
            if ($addIsActive) {
                $table->boolean('is_active')->default(true);
            }
            if ($addAvatarPath) {
                $table->string('avatar_path', 512)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = [];
        if (Schema::hasColumn('users', 'is_active')) {
            $columns[] = 'is_active';
        }
        if (Schema::hasColumn('users', 'avatar_path')) {
            $columns[] = 'avatar_path';
        }
        if ($columns === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
