<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public "Become a partner" applications (ADR-044). Minimal data under Law 18-07: no IP address or user agent;
 * consent timestamps and version are stored; contact data is anonymised by the retention command.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('status', 20)->default('pending');
            $table->string('organization_name', 200);
            $table->string('organization_type', 30);
            $table->string('website', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('contact_name', 150);
            $table->string('contact_name_ar', 150)->nullable();
            $table->string('contact_role', 120)->nullable();
            $table->string('contact_email', 255)->index();
            $table->string('contact_phone', 30)->nullable();
            $table->json('interests');
            $table->text('message')->nullable();
            $table->string('locale', 5)->default('ar');
            $table->timestamp('privacy_consent_at');
            $table->timestamp('terms_accepted_at');
            $table->string('consent_version', 20);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('contact_anonymised_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_applications');
    }
};
