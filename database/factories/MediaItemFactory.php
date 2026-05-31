<?php

namespace Database\Factories;

use App\Enums\MediaVisibility;
use App\Models\MediaItem;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MediaItem>
 */
class MediaItemFactory extends Factory
{
    public function definition(): array
    {
        $extensions = ['jpg', 'png', 'pdf', 'webp'];
        $extension = fake()->randomElement($extensions);
        $fileName = Str::random(12).'.'.$extension;
        $studioAppId = 1;

        return [
            'studio_app_id' => StudioApp::factory(),
            'media_collection_id' => null,
            'uploaded_by_user_id' => null,
            'original_name' => fake()->word().'.'.$extension,
            'file_name' => $fileName,
            'disk' => 'public',
            'path' => "media/{$studioAppId}/uncategorized/".Str::uuid()."/{$fileName}",
            'mime_type' => match ($extension) {
                'jpg' => 'image/jpeg',
                'png' => 'image/png',
                'pdf' => 'application/pdf',
                'webp' => 'image/webp',
                default => 'application/octet-stream',
            },
            'extension' => $extension,
            'size_bytes' => fake()->numberBetween(1024, 1048576),
            'visibility' => MediaVisibility::Private,
            'title' => null,
            'alt_text' => null,
            'description' => null,
            'metadata' => null,
            'archived_at' => null,
        ];
    }

    public function public(): static
    {
        return $this->state(['visibility' => MediaVisibility::Public]);
    }

    public function private(): static
    {
        return $this->state(['visibility' => MediaVisibility::Private]);
    }

    public function internal(): static
    {
        return $this->state(['visibility' => MediaVisibility::Internal]);
    }

    public function archived(): static
    {
        return $this->state(['archived_at' => now()]);
    }

    public function forApp(StudioApp $app): static
    {
        return $this->state(['studio_app_id' => $app->id]);
    }
}
