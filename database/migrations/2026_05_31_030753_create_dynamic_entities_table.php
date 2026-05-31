<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dynamic_entities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('api_path');
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_public')->default(false);
            $table->boolean('allow_create')->default(true);
            $table->boolean('allow_read')->default(true);
            $table->boolean('allow_update')->default(true);
            $table->boolean('allow_delete')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['studio_app_id', 'slug']);
            $table->unique(['studio_app_id', 'api_path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dynamic_entities');
    }
};
