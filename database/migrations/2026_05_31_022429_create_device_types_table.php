<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('key');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->json('capabilities')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['studio_app_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_types');
    }
};
