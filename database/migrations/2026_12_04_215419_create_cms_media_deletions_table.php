<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_media_deletions', function (Blueprint $table): void {
            $table->unsignedBigInteger('media_id')->primary();
            $table->string('disk', 32);
            $table->string('path');
            $table->string('name');
            $table->timestamp('requested_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_media_deletions');
    }
};
