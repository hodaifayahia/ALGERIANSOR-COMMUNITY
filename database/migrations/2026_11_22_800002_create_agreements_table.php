<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agreements registry (Phase 8 contract §3, ADR P8-A/P8-D): platform-level, optionally with a partner organisation
 * and a linked institution; one `is_primary` row is the ASR agreement shown on the public site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('organization_id')->nullable()->index()->constrained('organizations')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->index()->constrained('institutions')->nullOnDelete();
            $table->json('title');
            $table->string('type', 30)->nullable()->comment('AgreementType');
            $table->string('status', 30)->default('proposed')->index()->comment('AgreementStatus');
            $table->string('reference', 100)->nullable();
            $table->date('signed_at')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('objectives')->nullable();
            $table->json('parties')->nullable();
            $table->json('commitments')->nullable();
            $table->json('signatories')->nullable();
            $table->text('responsible_persons')->nullable();
            $table->boolean('is_primary')->default(false)->index();
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agreements');
    }
};
