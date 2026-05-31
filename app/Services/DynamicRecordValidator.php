<?php

namespace App\Services;

use App\Enums\DynamicFieldType;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\DynamicRecord;
use App\Models\MediaItem;
use App\Models\StudioApp;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DynamicRecordValidator
{
    /**
     * Validate and return clean data for a dynamic record payload.
     *
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, DynamicField>  $fields
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(
        array $payload,
        Collection $fields,
        ?DynamicRecord $existingRecord = null,
        ?StudioApp $studioApp = null,
    ): array {
        $errors = [];
        $clean = [];

        foreach ($fields as $field) {
            $key = $field->key;
            $hasValue = array_key_exists($key, $payload);
            $rawValue = $hasValue ? $payload[$key] : null;

            if (! $hasValue || $rawValue === null) {
                if ($field->isRequired()) {
                    $errors[$key][] = "The {$field->label} field is required.";

                    continue;
                }

                $defaultValue = isset($field->default_value['value']) ? $field->default_value['value'] : null;
                $clean[$key] = $rawValue ?? $defaultValue;

                continue;
            }

            $typeError = $this->validateType($field, $rawValue, $studioApp);
            if ($typeError !== null) {
                $errors[$key][] = $typeError;

                continue;
            }

            $clean[$key] = $this->castValue($field->type, $rawValue);
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    private function validateType(DynamicField $field, mixed $value, ?StudioApp $studioApp): ?string
    {
        return match ($field->type) {
            DynamicFieldType::String, DynamicFieldType::Text => is_string($value) ? null : "The {$field->label} must be a string.",
            DynamicFieldType::Integer => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "The {$field->label} must be an integer.",
            DynamicFieldType::Float => is_numeric($value) ? null : "The {$field->label} must be a number.",
            DynamicFieldType::Boolean => is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false'], true) ? null : "The {$field->label} must be a boolean.",
            DynamicFieldType::Date => $this->isValidDate($value) ? null : "The {$field->label} must be a valid date (Y-m-d).",
            DynamicFieldType::DateTime => $this->isValidDateTime($value) ? null : "The {$field->label} must be a valid datetime.",
            DynamicFieldType::Email => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? null : "The {$field->label} must be a valid email address.",
            DynamicFieldType::Url => filter_var($value, FILTER_VALIDATE_URL) !== false ? null : "The {$field->label} must be a valid URL.",
            DynamicFieldType::Enum => $this->isValidEnumOption($field, $value) ? null : "The {$field->label} must be one of the allowed options.",
            DynamicFieldType::Json => is_array($value) ? null : "The {$field->label} must be a valid JSON object.",
            DynamicFieldType::Array => is_array($value) ? null : "The {$field->label} must be an array.",
            DynamicFieldType::MediaId => $this->validateMediaId($field, $value, $studioApp),
        };
    }

    private function validateMediaId(DynamicField $field, mixed $value, ?StudioApp $studioApp): ?string
    {
        if (! (is_int($value) || ctype_digit((string) $value))) {
            return "The {$field->label} must be a valid media ID.";
        }

        $mediaId = (int) $value;

        $query = MediaItem::where('id', $mediaId)->whereNull('archived_at');

        if ($studioApp !== null) {
            $query->where('studio_app_id', $studioApp->id);
        }

        if (! $query->exists()) {
            return "The {$field->label} must reference a valid, active media item.";
        }

        return null;
    }

    private function castValue(DynamicFieldType $type, mixed $value): mixed
    {
        return match ($type) {
            DynamicFieldType::Integer => (int) $value,
            DynamicFieldType::Float => (float) $value,
            DynamicFieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            DynamicFieldType::MediaId => (int) $value,
            default => $value,
        };
    }

    private function isValidDate(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $d = \DateTime::createFromFormat('Y-m-d', $value);

        return $d !== false && $d->format('Y-m-d') === $value;
    }

    private function isValidDateTime(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        return strtotime($value) !== false;
    }

    private function isValidEnumOption(DynamicField $field, mixed $value): bool
    {
        $options = $field->options ?? [];
        if (empty($options)) {
            return true;
        }

        return in_array($value, $options, true);
    }

    /**
     * Check uniqueness of a field value within the entity and app scope.
     */
    public function checkUniqueness(DynamicEntity $entity, DynamicField $field, mixed $value, ?int $excludeRecordId = null): bool
    {
        $query = DynamicRecord::where('studio_app_id', $entity->studio_app_id)
            ->where('dynamic_entity_id', $entity->id)
            ->whereJsonContains("data->{$field->key}", $value);

        if ($excludeRecordId !== null) {
            $query->where('id', '!=', $excludeRecordId);
        }

        return ! $query->exists();
    }
}
