<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous first-party funnel events (ADR P3-H/P3-Q): no user id, no IP address, no user agent; `visitor_id`
 * only with analytics consent. Immutable (no updated_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversion_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('event', 40)->comment('ConversionEventType');
            $table->string('page', 40)->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('variant', 10)->nullable();
            $table->string('placement', 40)->nullable();
            $table->char('visitor_id', 36)->nullable()->index()->comment('Consented visitors only');
            $table->string('device', 10)->nullable()->comment('mobile|tablet|desktop');
            $table->string('referrer_host', 100)->nullable();
            $table->string('utm_source', 60)->nullable();
            $table->string('utm_medium', 60)->nullable();
            $table->string('utm_campaign', 80)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['event', 'created_at']);
            $table->index(['variant', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversion_events');
    }
};
