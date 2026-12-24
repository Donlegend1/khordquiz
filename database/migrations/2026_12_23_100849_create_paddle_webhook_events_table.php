<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every verified Paddle notification, stored before it's acknowledged: the
 * unique event id stops a redelivered event being applied twice, and events
 * that fail to process stay here (with the error) to be retried by
 * `php artisan paddle:retry-webhooks`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paddle_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_type');
            $table->timestamp('occurred_at')->nullable();
            $table->longText('payload');
            $table->timestamp('processed_at')->nullable()->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_webhook_events');
    }
};
