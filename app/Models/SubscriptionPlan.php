<?php

namespace App\Models;

use App\Enums\SubscriptionPlanStatus;
use Database\Factories\SubscriptionPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'key', 'name', 'description', 'status',
    'price_cents', 'currency', 'billing_interval',
    'limits', 'features', 'metadata',
    'is_public', 'sort_order',
])]
class SubscriptionPlan extends Model
{
    /** @use HasFactory<SubscriptionPlanFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionPlanStatus::class,
            'limits' => 'array',
            'features' => 'array',
            'metadata' => 'array',
            'is_public' => 'boolean',
            'price_cents' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<ClientSubscription, $this> */
    public function clientSubscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class);
    }

    public function isActive(): bool
    {
        return $this->status === SubscriptionPlanStatus::Active;
    }

    public function isPublic(): bool
    {
        return $this->is_public === true;
    }
}
