<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('key');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->json('value')->nullable();
            $table->string('type')->default('string');
            $table->string('group')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_encrypted')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['studio_app_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
