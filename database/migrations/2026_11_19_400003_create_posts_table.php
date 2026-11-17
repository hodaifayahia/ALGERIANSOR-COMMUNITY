<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Posts of a space (Phase 4 contract §3), institution-scoped (the space's institution). Body: sanitised rich text.
 * Media: `attachments` on the private disk (authorised download route).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('space_id')->index()->constrained('spaces')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('type', 20)->comment('PostType');
            $table->string('title', 160)->nullable();
            $table->longText('body')->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->boolean('poll_allows_multiple')->default(false);
            $table->timestamp('poll_closes_at')->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('comments_closed_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['space_id', 'created_at']);
            $table->index(['institution_id', 'created_at']);
            $table->index(['space_id', 'pinned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
