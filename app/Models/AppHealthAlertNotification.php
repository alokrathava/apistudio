<?php

namespace App\Models;

use Database\Factories\AppHealthAlertNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'app_health_alert_id',
    'studio_app_id',
    'channel',
    'recipient',
    'status',
    'subject',
    'payload',
    'error_message',
    'sent_at',
    'failed_at',
])]
class AppHealthAlertNotification extends Model
{
    /** @use HasFactory<AppHealthAlertNotificationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AppHealthAlert, $this> */
    public function appHealthAlert(): BelongsTo
    {
        return $this->belongsTo(AppHealthAlert::class);
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isSkipped(): bool
    {
        return $this->status === 'skipped';
    }

    public function markSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => 'failed',
            'failed_at' => now(),
            'error_message' => $message,
        ]);
    }

    public function markSkipped(string $reason): void
    {
        $this->update([
            'status' => 'skipped',
            'error_message' => $reason,
        ]);
    }
}
