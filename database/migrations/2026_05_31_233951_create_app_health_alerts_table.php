<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_health_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('level'); // warning | critical
            $table->string('status')->default('open'); // open | acknowledged | resolved
            $table->string('type'); // high_error_rate | high_5xx_rate | slow_response_time | critical_error_detected | no_traffic | custom
            $table->string('title');
            $table->text('message')->nullable();
            $table->json('metrics')->nullable();
            $table->timestamp('triggered_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('acknowledged_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_health_alerts');
    }
};
