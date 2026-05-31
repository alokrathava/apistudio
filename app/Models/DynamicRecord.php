<?php

namespace App\Models;

use App\Enums\DynamicRecordStatus;
use Database\Factories\DynamicRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'studio_app_id', 'dynamic_entity_id', 'created_by_user_id',
    'updated_by_user_id', 'data', 'status', 'published_at',
    'archived_at', 'metadata',
])]
class DynamicRecord extends Model
{
    /** @use HasFactory<DynamicRecordFactory> */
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
            'status' => DynamicRecordStatus::class,
            'data' => 'array',
            'metadata' => 'array',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return BelongsTo<DynamicEntity, $this> */
    public function dynamicEntity(): BelongsTo
    {
        return $this->belongsTo(DynamicEntity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function isDraft(): bool
    {
        return $this->status === DynamicRecordStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === DynamicRecordStatus::Published;
    }

    public function isArchived(): bool
    {
        return $this->status === DynamicRecordStatus::Archived;
    }

    public function publish(): void
    {
        $this->status = DynamicRecordStatus::Published;
        $this->published_at = $this->published_at ?? now();
        $this->archived_at = null;
        $this->save();
    }

    public function archive(): void
    {
        $this->status = DynamicRecordStatus::Archived;
        $this->archived_at = now();
        $this->save();
    }
}
