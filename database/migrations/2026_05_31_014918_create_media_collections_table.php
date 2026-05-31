<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_collections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('studio_app_id')->constrained('studio_apps')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('visibility')->default('private');
            $table->json('metadata')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['studio_app_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_collections');
    }
};
