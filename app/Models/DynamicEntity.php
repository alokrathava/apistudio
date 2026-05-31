<?php

namespace App\Models;

use Database\Factories\DynamicEntityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'studio_app_id', 'name', 'slug', 'description', 'api_path',
    'is_enabled', 'is_public', 'allow_create', 'allow_read',
    'allow_update', 'allow_delete', 'metadata',
])]
class DynamicEntity extends Model
{
    /** @use HasFactory<DynamicEntityFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_public' => 'boolean',
            'allow_create' => 'boolean',
            'allow_read' => 'boolean',
            'allow_update' => 'boolean',
            'allow_delete' => 'boolean',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return HasMany<DynamicField, $this> */
    public function dynamicFields(): HasMany
    {
        return $this->hasMany(DynamicField::class)->orderBy('sort_order');
    }

    /** @return HasMany<DynamicRecord, $this> */
    public function dynamicRecords(): HasMany
    {
        return $this->hasMany(DynamicRecord::class);
    }

    public function isEnabled(): bool
    {
        return $this->is_enabled;
    }

    public function isPublic(): bool
    {
        return $this->is_public;
    }

    public function allowsCreate(): bool
    {
        return $this->allow_create;
    }

    public function allowsRead(): bool
    {
        return $this->allow_read;
    }

    public function allowsUpdate(): bool
    {
        return $this->allow_update;
    }

    public function allowsDelete(): bool
    {
        return $this->allow_delete;
    }
}
