<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Badges and their holders (Phase 8 contract §3, ADR P8-I): platform-level catalogue with an optional threshold rule;
 * a badge is held once per member.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('key', 60)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon', 60)->comment('Heroicon case name');
            $table->string('color', 20)->default('primary');
            $table->string('metric', 30)->nullable()->comment('BadgeMetric');
            $table->unsignedInteger('threshold')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('badge_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('awarded_at');
            $table->foreignId('awarded_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();

            $table->unique(['badge_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_user');
        Schema::dropIfExists('badges');
    }
};
