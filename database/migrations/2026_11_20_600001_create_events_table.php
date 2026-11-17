<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Events and their registrations (ADR P56-J), institution-scoped. A registration carries a unique 32-character ticket
 * code (QR) and its check-in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('organizer_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('space_id')->nullable()->index()->constrained('spaces')->nullOnDelete();
            $table->string('title', 160);
            $table->longText('description')->nullable();
            $table->string('type', 30)->comment('EventType');
            $table->string('format', 20)->comment('EventFormat');
            $table->string('location', 255)->nullable();
            $table->string('online_url', 2048)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('registration_deadline')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('waitlist_enabled')->default(true);
            $table->boolean('is_public')->default(false);
            $table->string('status', 20)->default('draft')->comment('EventStatus');
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->comment('RegistrationStatus');
            $table->string('ticket_code', 32)->unique();
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->index(['event_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
    }
};
