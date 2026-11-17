<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reports on posts and comments (Phase 4 contract §3): one per reporter and target, institution-scoped (the
 * target's institution). Resolved reports are pruned after `asr.community.report_retention_days`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->morphs('reportable');
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30)->comment('ReportReason');
            $table->string('details', 500)->nullable();
            $table->string('status', 20)->default('open')->comment('ReportStatus');
            $table->foreignId('resolved_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['reportable_type', 'reportable_id', 'user_id']);
            $table->index(['reportable_type', 'reportable_id', 'status']);
            $table->index(['institution_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reports');
    }
};
