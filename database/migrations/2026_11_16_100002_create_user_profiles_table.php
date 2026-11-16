<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('member_type', 20)->index();
            $table->string('level', 10)->nullable()->index();
            $table->string('student_id', 32)->nullable()->unique();
            $table->string('employee_id', 32)->nullable()->unique();
            $table->foreignId('faculty_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->text('bio')->nullable();
            $table->json('skills')->nullable()->comment('List of skill labels');
            $table->string('visibility', 20)->default('platform');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
