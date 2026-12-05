<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_integration_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cms_revision_id')->constrained()->restrictOnDelete();
            $table->foreignId('administrator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->char('fingerprint', 64);
            $table->string('type', 24);
            $table->string('result', 24);
            $table->timestamp('created_at');
            $table->index(['cms_revision_id', 'fingerprint', 'type', 'id'], 'appointment_checks_revision');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_integration_verifications');
    }
};
