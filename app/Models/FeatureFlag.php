<?php

namespace App\Models;

use Database\Factories\FeatureFlagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['studio_app_id', 'key', 'name', 'description', 'is_enabled', 'is_public', 'conditions', 'rollout_percentage', 'starts_at', 'ends_at'])]
class FeatureFlag extends Model
{
    /** @use HasFactory<FeatureFlagFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_public' => 'boolean',
            'conditions' => 'array',
            'rollout_percentage' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    public function isWithinSchedule(): bool
    {
        $now = Carbon::now();

        if ($this->starts_at !== null && $now->isBefore($this->starts_at)) {
            return false;
        }

        if ($this->ends_at !== null && $now->isAfter($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function isActive(): bool
    {
        return $this->is_enabled && $this->isWithinSchedule();
    }

    public function isPublic(): bool
    {
        return $this->is_public;
    }
}
