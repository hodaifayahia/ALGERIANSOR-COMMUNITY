<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Press, TV, radio, online and podcast mentions. Media `outlet_logo`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_mentions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('kind', 20)->comment('MediaMentionKind');
            $table->json('outlet');
            $table->json('title');
            $table->string('language', 5)->nullable()->comment('Locale of the piece');
            $table->string('url', 500)->nullable();
            $table->date('published_on')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'published_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_mentions');
    }
};
