<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'code')) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            }
        });

        DB::table('projects')->where('status', 'paused')->update(['status' => 'on_hold']);
        DB::table('projects')->where('status', 'archived')->update(['status' => 'completed']);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
        });
    }
};
