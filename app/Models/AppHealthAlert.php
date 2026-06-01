<?php

namespace App\Models;

use Database\Factories\AppHealthAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'studio_app_id',
    'level',
    'status',
    'type',
    'title',
    'message',
    'metrics',
    'triggered_at',
    'acknowledged_at',
    'resolved_at',
    'acknowledged_by_user_id',
    'resolved_by_user_id',
])]
class AppHealthAlert extends Model
{
    /** @use HasFactory<AppHealthAlertFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metrics' => 'array',
            'triggered_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return HasMany<AppHealthAlertNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(AppHealthAlertNotification::class);
    }

    /** @return BelongsTo<User, $this> */
    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function isWarning(): bool
    {
        return $this->level === 'warning';
    }

    public function isCritical(): bool
    {
        return $this->level === 'critical';
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isAcknowledged(): bool
    {
        return $this->status === 'acknowledged';
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function acknowledge(User $user): void
    {
        $this->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'acknowledged_by_user_id' => $user->id,
        ]);
    }

    public function resolve(User $user): void
    {
        $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by_user_id' => $user->id,
        ]);
    }
}
