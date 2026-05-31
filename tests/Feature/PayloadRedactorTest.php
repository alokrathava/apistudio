<?php

use App\Services\PayloadRedactor;

test('redacts password', function () {
    $result = PayloadRedactor::redact(['password' => 'secret123']);

    expect($result['password'])->toBe('[REDACTED]');
});

test('redacts password_confirmation', function () {
    $result = PayloadRedactor::redact(['password_confirmation' => 'secret123']);

    expect($result['password_confirmation'])->toBe('[REDACTED]');
});

test('redacts token', function () {
    $result = PayloadRedactor::redact(['token' => 'abc123token']);

    expect($result['token'])->toBe('[REDACTED]');
});

test('redacts access_token', function () {
    $result = PayloadRedactor::redact(['access_token' => 'abc123token']);

    expect($result['access_token'])->toBe('[REDACTED]');
});

test('redacts refresh_token', function () {
    $result = PayloadRedactor::redact(['refresh_token' => 'abc123token']);

    expect($result['refresh_token'])->toBe('[REDACTED]');
});

test('redacts api_key', function () {
    $result = PayloadRedactor::redact(['api_key' => 'somekey']);

    expect($result['api_key'])->toBe('[REDACTED]');
});

test('redacts secret', function () {
    $result = PayloadRedactor::redact(['secret' => 'mysecret']);

    expect($result['secret'])->toBe('[REDACTED]');
});

test('redacts authorization header', function () {
    $result = PayloadRedactor::redact(['authorization' => 'Bearer token123']);

    expect($result['authorization'])->toBe('[REDACTED]');
});

test('redacts x-api-key header', function () {
    $result = PayloadRedactor::redact(['x-api-key' => 'keyvalue']);

    expect($result['x-api-key'])->toBe('[REDACTED]');
});

test('redacts nested sensitive keys', function () {
    $result = PayloadRedactor::redact([
        'user' => [
            'name' => 'Alice',
            'password' => 'hunter2',
        ],
    ]);

    expect($result['user']['name'])->toBe('Alice')
        ->and($result['user']['password'])->toBe('[REDACTED]');
});

test('does not redact normal safe fields', function () {
    $result = PayloadRedactor::redact([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'role' => 'admin',
    ]);

    expect($result['name'])->toBe('Alice')
        ->and($result['email'])->toBe('alice@example.com')
        ->and($result['role'])->toBe('admin');
});

test('preserves structure of non-sensitive nested data', function () {
    $result = PayloadRedactor::redact([
        'meta' => [
            'source' => 'web',
            'version' => '1.0',
        ],
        'password' => 'secret',
    ]);

    expect($result['meta'])->toBeArray()
        ->and($result['meta']['source'])->toBe('web')
        ->and($result['password'])->toBe('[REDACTED]');
});

test('returns empty array unchanged', function () {
    $result = PayloadRedactor::redact([]);

    expect($result)->toBe([]);
});
