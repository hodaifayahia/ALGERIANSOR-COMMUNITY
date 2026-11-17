<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MFI incubator journeys (Phase 7 contract §3): one journey per student, versioned Lean Canvases, stage submissions
 * and mentor feedback. Institution-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mfi_journeys', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('mentor_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->index()->constrained('projects')->nullOnDelete();
            $table->string('venture_name', 120)->nullable();
            $table->string('tagline', 255)->nullable();
            $table->string('stage', 20)->default('idea')->comment('MfiStage');
            $table->boolean('is_social_enterprise')->default(false);
            $table->boolean('is_public')->default(false);
            $table->timestamp('launched_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'stage']);
        });

        Schema::create('lean_canvases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mfi_journey_id')->constrained('mfi_journeys')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('problem')->nullable();
            $table->text('customer_segments')->nullable();
            $table->text('unique_value_proposition')->nullable();
            $table->text('solution')->nullable();
            $table->text('channels')->nullable();
            $table->text('revenue_streams')->nullable();
            $table->text('cost_structure')->nullable();
            $table->text('key_metrics')->nullable();
            $table->text('unfair_advantage')->nullable();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['mfi_journey_id', 'version']);
        });

        Schema::create('mfi_stage_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('mfi_journey_id')->constrained('mfi_journeys')->cascadeOnDelete();
            $table->string('stage', 20)->comment('MfiStage');
            $table->text('notes');
            $table->string('status', 20)->default('pending')->comment('StageSubmissionStatus');
            $table->foreignId('reviewed_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 1000)->nullable();
            $table->timestamps();

            $table->index(['mfi_journey_id', 'status']);
        });

        Schema::create('mfi_feedback', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('mfi_journey_id')->constrained('mfi_journeys')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('lean_canvas_id')->nullable()->index()->constrained('lean_canvases')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['mfi_journey_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfi_feedback');
        Schema::dropIfExists('mfi_stage_submissions');
        Schema::dropIfExists('lean_canvases');
        Schema::dropIfExists('mfi_journeys');
    }
};
