<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Talent profiles (Phase 8 contract §3, ADR P8-B): one per student, institution-scoped, with a visibility level.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talent_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('headline', 120)->nullable();
            $table->text('bio')->nullable();
            $table->json('categories')->comment('list of TalentCategory');
            $table->json('skills');
            $table->json('links');
            $table->boolean('is_open_to_opportunities')->default(false);
            $table->string('visibility', 20)->default('institution')->index()->comment('TalentVisibility');
            $table->timestamp('public_consent_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_profiles');
    }
};
