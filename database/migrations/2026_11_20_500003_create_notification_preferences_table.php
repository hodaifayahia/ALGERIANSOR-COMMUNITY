<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-member e-mail preference per notification category (ADR P56-G; in-app is always on) and the teachers' open
 * inbox flag on their profile (MessagingAccess).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 30)->comment('NotificationCategory');
            $table->boolean('mail');
            $table->timestamps();

            $table->unique(['user_id', 'category']);
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->boolean('open_inbox')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn('open_inbox');
        });

        Schema::dropIfExists('notification_preferences');
    }
};
