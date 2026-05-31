<?php

namespace App\Models;

use App\Enums\ClientDomainStatus;
use Database\Factories\ClientDomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_account_id', 'domain', 'status',
    'verification_token', 'verified_at', 'primary_at', 'metadata',
])]
class ClientDomain extends Model
{
    /** @use HasFactory<ClientDomainFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClientDomainStatus::class,
            'metadata' => 'array',
            'verified_at' => 'datetime',
            'primary_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClientAccount, $this> */
    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    public function isPending(): bool
    {
        return $this->status === ClientDomainStatus::Pending;
    }

    public function isVerified(): bool
    {
        return $this->status === ClientDomainStatus::Verified;
    }

    public function isPrimary(): bool
    {
        return $this->primary_at !== null;
    }
}
