<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_details', function (Blueprint $table) {
            if (Schema::hasColumn('project_details', 'project_id')) {
                $table->dropForeign(['project_id']);
            }
        });

        Schema::dropIfExists('project_details');

        Schema::create('project_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('project_id')->index();
            $table->string('type');
            $table->string('title');
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('url')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by')->index();
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['project_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_details');

        Schema::create('project_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('project_id')->unique();
            $table->string('repo_url')->nullable();
            $table->string('server_host')->nullable();
            $table->string('login_username')->nullable();
            $table->text('api_key')->nullable();
            $table->timestamps();
        });
    }
};
