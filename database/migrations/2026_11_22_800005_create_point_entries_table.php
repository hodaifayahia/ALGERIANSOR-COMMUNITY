<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Points ledger (Phase 8 contract §3, ADR P8-H): append-only, one automatic row per (user, source, subject).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('source', 30)->comment('PointSource');
            $table->integer('points');
            $table->decimal('quantity', 8, 2)->default(1);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('awarded_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'source', 'subject_type', 'subject_id']);
            $table->index(['institution_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_entries');
    }
};
