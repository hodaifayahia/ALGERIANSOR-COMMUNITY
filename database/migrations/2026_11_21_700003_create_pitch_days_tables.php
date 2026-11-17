<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pitch days (Phase 7 contract §3): jurors, entries (MFI journeys at stage ≥ pitch) and the jurors' scores.
 * Institution-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pitch_days', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->index()->constrained('events')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->date('held_on');
            $table->string('status', 20)->default('draft')->comment('PitchDayStatus');
            $table->unsignedTinyInteger('winners_count')->default(3);
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'held_on']);
        });

        Schema::create('pitch_day_jurors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pitch_day_id')->constrained('pitch_days')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['pitch_day_id', 'user_id']);
        });

        Schema::create('pitch_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pitch_day_id')->constrained('pitch_days')->cascadeOnDelete();
            $table->foreignId('mfi_journey_id')->index()->constrained('mfi_journeys')->cascadeOnDelete();
            $table->decimal('average_score', 5, 2)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->boolean('is_winner')->default(false);
            $table->timestamps();

            $table->unique(['pitch_day_id', 'mfi_journey_id']);
            $table->index(['pitch_day_id', 'is_winner']);
        });

        Schema::create('pitch_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pitch_entry_id')->constrained('pitch_entries')->cascadeOnDelete();
            $table->foreignId('juror_id')->index()->constrained('users')->cascadeOnDelete();
            $table->json('scores');
            $table->decimal('total', 5, 2);
            $table->string('comment', 1000)->nullable();
            $table->timestamps();

            $table->unique(['pitch_entry_id', 'juror_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pitch_scores');
        Schema::dropIfExists('pitch_entries');
        Schema::dropIfExists('pitch_day_jurors');
        Schema::dropIfExists('pitch_days');
    }
};
