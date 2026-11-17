<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Testimonials with recorded consent and moderation (Law 18-07). Media: `photo` (private original, public
 * conversions) and `consent_document` (private, never public).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('audience', 20)->comment('TestimonialAudience');
            $table->json('author_name');
            $table->json('author_role')->nullable();
            $table->json('context')->nullable();
            $table->json('quote');
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->index()->constrained('organizations')->nullOnDelete();
            $table->string('video_url', 255)->nullable()->comment('YouTube only, rendered through VideoFacade');
            $table->string('status', 20)->default('pending')->comment('TestimonialStatus');
            $table->timestamp('consent_given_at')->nullable();
            $table->boolean('consent_photo')->default(false);
            $table->boolean('consent_video')->default(false);
            $table->text('consent_note')->nullable();
            $table->foreignId('consent_recorded_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'audience', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
