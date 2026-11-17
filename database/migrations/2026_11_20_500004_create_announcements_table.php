<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements (ADR P56-I): national (null institution, shared rows) or of one institution, with an audience, optional
 * publication and expiry dates and a read/acknowledgement log. Media: `attachments` on the private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('institution_id')->nullable()->index()->constrained('institutions')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->longText('body');
            $table->string('priority', 20)->default('normal')->comment('AnnouncementPriority');
            $table->string('audience', 20)->default('all')->comment('AnnouncementAudience');
            $table->json('audience_roles')->nullable();
            $table->json('audience_levels')->nullable();
            $table->foreignId('faculty_id')->nullable()->index()->constrained('faculties')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->index()->constrained('departments')->nullOnDelete();
            $table->foreignId('space_id')->nullable()->index()->constrained('spaces')->nullOnDelete();
            $table->boolean('requires_acknowledgement')->default(false);
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['institution_id', 'publish_at']);
            $table->index(['notified_at', 'publish_at']);
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamp('acknowledged_at')->nullable();

            $table->unique(['announcement_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
    }
};
