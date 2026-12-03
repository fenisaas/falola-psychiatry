<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('layout');
            $table->timestamps();
        });

        Schema::create('cms_media', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 32);
            $table->string('path');
            $table->string('mime_type');
            $table->string('alt_text')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('administrators')->nullOnDelete();
            $table->timestamps();
            $table->unique(['disk', 'path']);
        });

        Schema::create('cms_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cms_page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('sections');
            $table->string('status', 16);
            $table->foreignId('created_by')->nullable()->constrained('administrators')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('administrators')->nullOnDelete();
            $table->foreignId('restored_from_id')->nullable()->constrained('cms_revisions')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['cms_page_id', 'number']);
            $table->index(['cms_page_id', 'status']);
        });

        Schema::create('cms_revision_media', function (Blueprint $table): void {
            $table->foreignId('cms_revision_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cms_media_id')->constrained('cms_media')->restrictOnDelete();
            $table->primary(['cms_revision_id', 'cms_media_id']);
            $table->index('cms_media_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_revision_media');
        Schema::dropIfExists('cms_revisions');
        Schema::dropIfExists('cms_media');
        Schema::dropIfExists('cms_pages');
    }
};
