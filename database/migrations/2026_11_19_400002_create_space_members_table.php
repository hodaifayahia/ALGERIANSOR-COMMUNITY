<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memberships of a space (Phase 4 contract §3): one row per member and space, whatever its state (request,
 * invitation, active, banned). One holder per club office. Reached through the scoped space (no institution).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('space_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->index()->constrained('spaces')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->default('member')->comment('SpaceRole');
            $table->string('status', 20)->default('active')->comment('SpaceMemberStatus');
            $table->string('club_office', 20)->nullable()->comment('ClubOffice');
            $table->foreignId('invited_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('muted_until')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['space_id', 'user_id']);
            $table->unique(['space_id', 'club_office']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('space_members');
    }
};
