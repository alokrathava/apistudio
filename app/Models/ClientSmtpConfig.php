<?php

namespace App\Models;

use App\Enums\ClientSmtpStatus;
use Database\Factories\ClientSmtpConfigFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_account_id', 'name', 'host', 'port', 'encryption',
    'username', 'from_name', 'from_email', 'reply_to_email',
    'status', 'last_tested_at', 'metadata',
])]
class ClientSmtpConfig extends Model
{
    /** @use HasFactory<ClientSmtpConfigFactory> */
    use HasFactory;

    /** password_encrypted is intentionally excluded from fillable and never serialized. */
    protected $hidden = ['password_encrypted'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClientSmtpStatus::class,
            'metadata' => 'array',
            'last_tested_at' => 'datetime',
            'port' => 'integer',
        ];
    }

    /** @return BelongsTo<ClientAccount, $this> */
    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    public function isActive(): bool
    {
        return $this->status === ClientSmtpStatus::Active;
    }

    public function maskPassword(): string
    {
        return '••••••••';
    }
}
