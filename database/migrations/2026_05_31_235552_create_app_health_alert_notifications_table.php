<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_health_alert_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_health_alert_id')->constrained('app_health_alerts')->cascadeOnDelete();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('channel'); // email | webhook | internal
            $table->string('recipient')->nullable();
            $table->string('status')->default('pending'); // pending | sent | failed | skipped
            $table->string('subject')->nullable();
            $table->json('payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['studio_app_id', 'status']);
            $table->index(['app_health_alert_id', 'channel', 'recipient'], 'ahan_alert_channel_recipient_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_health_alert_notifications');
    }
};
