<?php

namespace App\Models;

use App\Enums\DynamicFieldType;
use Database\Factories\DynamicFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dynamic_entity_id', 'key', 'label', 'description', 'type',
    'is_required', 'is_unique', 'is_searchable', 'is_filterable',
    'default_value', 'validation_rules', 'options', 'sort_order', 'metadata',
])]
class DynamicField extends Model
{
    /** @use HasFactory<DynamicFieldFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DynamicFieldType::class,
            'is_required' => 'boolean',
            'is_unique' => 'boolean',
            'is_searchable' => 'boolean',
            'is_filterable' => 'boolean',
            'default_value' => 'array',
            'validation_rules' => 'array',
            'options' => 'array',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<DynamicEntity, $this> */
    public function dynamicEntity(): BelongsTo
    {
        return $this->belongsTo(DynamicEntity::class);
    }

    public function isRequired(): bool
    {
        return $this->is_required;
    }

    public function isUnique(): bool
    {
        return $this->is_unique;
    }

    public function isSearchable(): bool
    {
        return $this->is_searchable;
    }

    public function isFilterable(): bool
    {
        return $this->is_filterable;
    }
}
