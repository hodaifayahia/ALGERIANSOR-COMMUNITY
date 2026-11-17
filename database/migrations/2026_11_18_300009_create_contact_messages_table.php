<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact-form messages (admin inbox). No IP address, no user agent (Law 18-07, minimal data).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('category', 20)->index()->comment('ContactCategory');
            $table->string('name', 150);
            $table->string('email', 255);
            $table->string('phone', 20)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('locale', 5);
            $table->string('status', 20)->default('new')->comment('ContactMessageStatus');
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('consent_version', 20);
            $table->timestamp('consented_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
