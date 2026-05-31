<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DynamicFieldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'description' => $this->description,
            'type' => $this->type->value,
            'is_required' => $this->is_required,
            'is_unique' => $this->is_unique,
            'is_searchable' => $this->is_searchable,
            'is_filterable' => $this->is_filterable,
            'options' => $this->options,
        ];
    }
}
