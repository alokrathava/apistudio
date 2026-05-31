<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DynamicFieldType: string implements HasLabel
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Float = 'float';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'datetime';
    case Email = 'email';
    case Url = 'url';
    case Enum = 'enum';
    case Json = 'json';
    case Array = 'array';
    case MediaId = 'media_id';

    public function getLabel(): string
    {
        return match ($this) {
            self::String => 'String',
            self::Text => 'Text',
            self::Integer => 'Integer',
            self::Float => 'Float',
            self::Boolean => 'Boolean',
            self::Date => 'Date',
            self::DateTime => 'Date & Time',
            self::Email => 'Email',
            self::Url => 'URL',
            self::Enum => 'Enum (Options)',
            self::Json => 'JSON',
            self::Array => 'Array',
            self::MediaId => 'Media ID',
        };
    }
}
