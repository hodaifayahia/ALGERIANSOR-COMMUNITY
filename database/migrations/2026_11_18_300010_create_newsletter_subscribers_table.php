<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Newsletter addresses (explicit consent + double opt-in; unsubscribing deletes the row). No IP address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('email', 255)->unique()->comment('Stored lower-cased');
            $table->string('locale', 5);
            $table->string('status', 20)->default('pending')->index()->comment('NewsletterSubscriptionStatus');
            $table->string('source', 40)->nullable()->comment('Form placement');
            $table->string('consent_version', 20);
            $table->timestamp('consented_at');
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
