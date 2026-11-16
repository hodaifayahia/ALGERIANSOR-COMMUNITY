<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner organisations (ADR-044). Platform-level (no institution, D11); shown publicly only when `is_public`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('short_name')->nullable();
            $table->json('description')->nullable();
            $table->string('type', 30)->index();
            $table->string('tier', 20)->nullable()->index()->comment('PartnerTier; null = no display tier');
            $table->string('website', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('city', 120)->nullable();
            $table->json('social_links')->nullable()->comment('Object keyed by network (facebook, instagram, linkedin, x, youtube, tiktok) => https URL');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->date('partnership_started_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'is_public', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
