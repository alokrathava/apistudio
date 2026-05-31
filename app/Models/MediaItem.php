<?php

namespace App\Models;

use App\Enums\MediaVisibility;
use Database\Factories\MediaItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'studio_app_id',
    'media_collection_id',
    'uploaded_by_user_id',
    'original_name',
    'file_name',
    'disk',
    'path',
    'mime_type',
    'extension',
    'size_bytes',
    'visibility',
    'title',
    'alt_text',
    'description',
    'metadata',
    'archived_at',
])]
class MediaItem extends Model
{
    /** @use HasFactory<MediaItemFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The columns considered as UUIDs.
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => MediaVisibility::class,
            'metadata' => 'array',
            'archived_at' => 'datetime',
            'size_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return BelongsTo<MediaCollection, $this> */
    public function mediaCollection(): BelongsTo
    {
        return $this->belongsTo(MediaCollection::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function isPublic(): bool
    {
        return $this->visibility === MediaVisibility::Public;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === MediaVisibility::Private;
    }

    public function isInternal(): bool
    {
        return $this->visibility === MediaVisibility::Internal;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): bool
    {
        return $this->forceFill(['archived_at' => now()])->save();
    }

    public function storagePath(): string
    {
        return $this->path;
    }

    public function publicUrl(): ?string
    {
        if (! $this->isPublic()) {
            return null;
        }

        return Storage::disk($this->disk)->url($this->path);
    }
}
