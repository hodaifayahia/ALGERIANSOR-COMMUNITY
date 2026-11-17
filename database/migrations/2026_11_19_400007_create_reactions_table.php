<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reactions on posts and comments (Phase 4 contract §3): one per member and item. Reached through the scoped
 * post or comment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->morphs('reactable');
            $table->string('type', 20)->comment('ReactionType');
            $table->timestamps();

            $table->unique(['reactable_type', 'reactable_id', 'user_id']);
            $table->index(['reactable_type', 'reactable_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
