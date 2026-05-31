<?php

namespace App\Models;

use Database\Factories\AppKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['studio_app_id', 'name', 'key_prefix', 'key_hash', 'abilities', 'last_used_at', 'expires_at', 'revoked_at'])]
class AppKey extends Model
{
    /** @use HasFactory<AppKeyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isActive(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function revoke(): void
    {
        $this->update(['revoked_at' => now()]);
    }

    /**
     * Generate a raw app key and return [rawKey, prefix, hash].
     *
     * @return array{rawKey: string, prefix: string, hash: string}
     */
    public static function generateKey(): array
    {
        $rawKey = 'ask_' . Str::random(40);
        $prefix = substr($rawKey, 0, 12);
        $hash = hash('sha256', $rawKey);

        return compact('rawKey', 'prefix', 'hash');
    }
}
