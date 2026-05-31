<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_check_ins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->nullable();
            $table->unsignedTinyInteger('battery_level')->nullable();
            $table->string('charging_status')->nullable();
            $table->string('network_type')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('app_version')->nullable();
            $table->string('os_version')->nullable();
            $table->json('health')->nullable();
            $table->json('telemetry')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('checked_in_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_check_ins');
    }
};
