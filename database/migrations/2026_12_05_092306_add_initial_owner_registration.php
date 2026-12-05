<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('administrator_account_lock', 'initial_owner_established_at')) {
            Schema::table('administrator_account_lock', function (Blueprint $table): void {
                $table->timestamp('initial_owner_established_at')->nullable();
            });
        }

        if (DB::table('administrators')->exists() || DB::table('admin_activities')->where('action', 'Created initial owner')->exists()) {
            DB::table('administrator_account_lock')->where('id', 1)->whereNull('initial_owner_established_at')
                ->update(['initial_owner_established_at' => now()]);
        }

        if (! Schema::hasTable('initial_owner_authorizations')) {
            Schema::create('initial_owner_authorizations', function (Blueprint $table): void {
                $table->id();
                $table->char('token_hash', 64)->unique();
                $table->string('email', 254);
                $table->timestamp('activated_at');
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('invalidated_at')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('initial_owner_authorizations');
        Schema::table('administrator_account_lock', function (Blueprint $table): void {
            $table->dropColumn('initial_owner_established_at');
        });
    }
};
