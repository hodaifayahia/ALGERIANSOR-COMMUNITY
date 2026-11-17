<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Community spaces and clubs (Phase 4 contract §3), institution-scoped. Media: `cover` (private original, public
 * re-encoded conversions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->index()->constrained('institutions')->restrictOnDelete();
            $table->string('kind', 20)->default('community')->comment('SpaceKind');
            $table->string('access', 20)->default('open')->comment('SpaceAccess');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'kind']);
            $table->index(['institution_id', 'access']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};
