<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Team section members (ALGERIANSOR COMMUNITY team and university coordinators). Media `photo`, shown only with
 * photo consent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('group', 20)->comment('TeamGroup');
            $table->string('name_ar', 150);
            $table->string('name_latin', 150);
            $table->json('role');
            $table->json('bio')->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->timestamp('photo_consent_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'group', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
