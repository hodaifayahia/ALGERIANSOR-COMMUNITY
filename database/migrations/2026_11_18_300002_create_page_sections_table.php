<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordered sections of a public page (Phase 3 contract §2.2, §3). `content` holds the type's CMS keys (translatable
 * leaves `{ar, fr, en}`), `options` its non-translatable settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('public_page_id')->constrained('public_pages')->cascadeOnDelete();
            $table->string('type', 40)->index()->comment('SectionType');
            $table->string('anchor', 60)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->json('heading')->nullable();
            $table->json('intro')->nullable();
            $table->json('seo_summary')->nullable();
            $table->json('content')->nullable();
            $table->json('options')->nullable();
            $table->string('empty_behaviour', 20)->default('hide')->comment('SectionEmptyBehaviour');
            $table->foreignId('updated_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['public_page_id', 'is_visible', 'sort_order']);
            $table->unique(['public_page_id', 'anchor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
