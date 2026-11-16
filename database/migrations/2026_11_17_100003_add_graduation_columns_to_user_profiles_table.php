<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alumni (ADR-045): graduation keeps the academic history and records when, in which year and by whom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->timestamp('graduated_at')->nullable();
            $table->foreignId('graduated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['member_type', 'graduation_year']);
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropIndex(['member_type', 'graduation_year']);
            $table->dropConstrainedForeignId('graduated_by');
            $table->dropColumn(['graduation_year', 'graduated_at']);
        });
    }
};
