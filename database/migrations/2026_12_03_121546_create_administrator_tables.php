<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrators', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 16);
            $table->boolean('active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->unsignedInteger('session_version')->default(0);
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->index(['role', 'active']);
        });

        Schema::create('administrator_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('administrator_account_lock', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
        });

        DB::table('administrator_account_lock')->insert(['id' => 1]);

        Schema::create('admin_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('administrator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->string('subject');
            $table->string('action');
            $table->string('publication_status', 16)->nullable();
            $table->boolean('is_content')->default(false);
            $table->timestamp('created_at');
            $table->index(['is_content', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::dropIfExists('administrator_account_lock');
        Schema::dropIfExists('administrator_password_reset_tokens');
        Schema::dropIfExists('administrators');
    }
};
