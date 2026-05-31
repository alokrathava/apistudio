<?php

namespace App\Models;

use App\Enums\MediaVisibility;
use Database\Factories\MediaCollectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['studio_app_id', 'name', 'slug', 'description', 'visibility', 'metadata', 'is_enabled'])]
class MediaCollection extends Model
{
    /** @use HasFactory<MediaCollectionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => MediaVisibility::class,
            'metadata' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return HasMany<MediaItem, $this> */
    public function mediaItems(): HasMany
    {
        return $this->hasMany(MediaItem::class);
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

    public function isEnabled(): bool
    {
        return $this->is_enabled;
    }
}
