<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Volunteering (ADR P56-L): initiatives linked to causes, their sessions, volunteers and the hours they log
 * (approved by the supervisor, immutable once approved). Institution-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initiatives', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('supervisor_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->longText('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('slots')->nullable();
            $table->string('status', 20)->default('draft')->comment('InitiativeStatus');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'status']);
        });

        Schema::create('cause_initiative', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cause_id')->index()->constrained('causes')->cascadeOnDelete();
            $table->foreignId('initiative_id')->constrained('initiatives')->cascadeOnDelete();

            $table->unique(['initiative_id', 'cause_id']);
        });

        Schema::create('initiative_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiative_id')->constrained('initiatives')->cascadeOnDelete();
            $table->string('title', 160)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('location', 255)->nullable();
            $table->timestamps();

            $table->index(['initiative_id', 'starts_at']);
        });

        Schema::create('initiative_volunteers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiative_id')->constrained('initiatives')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('active')->comment('VolunteerStatus');
            $table->timestamp('joined_at');
            $table->foreignId('removed_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['initiative_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('volunteer_hours', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('initiative_id')->constrained('initiatives')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('initiative_session_id')->nullable()->index()->constrained('initiative_sessions')->nullOnDelete();
            $table->date('worked_on');
            $table->decimal('hours', 4, 2);
            $table->string('description', 1000);
            $table->string('status', 20)->default('pending')->comment('HoursStatus');
            $table->foreignId('reviewed_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();

            $table->index(['initiative_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_hours');
        Schema::dropIfExists('initiative_volunteers');
        Schema::dropIfExists('initiative_sessions');
        Schema::dropIfExists('cause_initiative');
        Schema::dropIfExists('initiatives');
    }
};
