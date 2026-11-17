<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SRFP projects (Phase 7 contract §3): projects linked to causes, their team, the rubric reviews and the support
 * votes. Institution-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('lead_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->string('summary', 500);
            $table->text('problem')->nullable();
            $table->string('target_community', 500)->nullable();
            $table->text('solution')->nullable();
            $table->string('category', 30)->comment('ProjectCategory');
            $table->decimal('budget_estimate', 12, 2)->nullable();
            $table->unsignedTinyInteger('duration_months')->nullable();
            $table->text('required_support')->nullable();
            $table->string('status', 20)->default('draft')->comment('ProjectStatus');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamp('voting_starts_at')->nullable();
            $table->timestamp('voting_ends_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'status']);
            $table->index(['status', 'voting_ends_at']);
        });

        Schema::create('cause_project', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cause_id')->index()->constrained('causes')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();

            $table->unique(['project_id', 'cause_id']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->comment('ProjectMemberRole');
            $table->timestamp('joined_at');
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('project_reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->json('scores')->nullable();
            $table->decimal('total', 5, 2)->nullable();
            $table->string('recommendation', 20)->nullable()->comment('ReviewRecommendation');
            $table->text('public_comment')->nullable();
            $table->text('private_comment')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'reviewer_id']);
        });

        Schema::create('project_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_votes');
        Schema::dropIfExists('project_reviews');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('cause_project');
        Schema::dropIfExists('projects');
    }
};
