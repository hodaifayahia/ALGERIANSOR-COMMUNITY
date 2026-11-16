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
        Schema::create('causes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique();
            $table->unsignedTinyInteger('sdg_number')->nullable()->unique()->comment('UN Sustainable Development Goal number (1-17); null for local causes');
            $table->json('name');
            $table->json('short_name')->nullable();
            $table->json('description')->nullable();
            $table->string('color', 7);
            $table->string('icon', 64)->nullable()->comment('Filament Heroicon enum case name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('causes');
    }
};
