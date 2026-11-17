<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Devices registered through the mobile API (Phase 9 contract §3, ADR P9-H): one row per FCM registration token,
 * personal (no institution), removed with the member or with the access token that registered it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->foreignId('personal_access_token_id')->nullable()->index()->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->string('platform', 16)->comment('DevicePlatform');
            $table->string('token', 512)->unique()->comment('FCM registration token, never returned or exported');
            $table->string('name', 100)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
