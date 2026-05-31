<?php

namespace App\Services;

class PayloadRedactor
{
    private const REDACTED = '[REDACTED]';

    /** @var array<int, string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'app_key',
        'key_hash',
        'secret',
        'client_secret',
        'authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
        'x-app-key',
    ];

    /**
     * Recursively redact sensitive keys from a payload array.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function redact(array $payload): array
    {
        $result = [];

        foreach ($payload as $key => $value) {
            if (self::isSensitiveKey((string) $key)) {
                $result[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $result[$key] = self::redact($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function isSensitiveKey(string $key): bool
    {
        return in_array(strtolower($key), self::SENSITIVE_KEYS, strict: true);
    }
}
