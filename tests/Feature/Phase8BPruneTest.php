<?php

use App\Models\ApiRequestLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('dry-run reports old log count without deleting', function () {
    ApiRequestLog::factory()->count(5)->create(['created_at' => now()->subDays(60)]);
    ApiRequestLog::factory()->count(3)->create(['created_at' => now()->subDays(1)]);

    $this->artisan('api-logs:prune --days=30 --dry-run')
        ->assertSuccessful()
        ->expectsOutputToContain('[dry-run] 5 log(s) would be deleted');

    expect(ApiRequestLog::count())->toBe(8);
});

test('prune deletes logs older than specified days', function () {
    ApiRequestLog::factory()->count(4)->create(['created_at' => now()->subDays(31)]);
    ApiRequestLog::factory()->count(2)->create(['created_at' => now()->subDays(1)]);

    $this->artisan('api-logs:prune --days=30')
        ->assertSuccessful()
        ->expectsOutputToContain('Deleted 4 API request log(s)');

    expect(ApiRequestLog::count())->toBe(2);
});

test('prune keeps logs newer than cutoff', function () {
    ApiRequestLog::factory()->count(3)->create(['created_at' => now()->subDays(10)]);

    $this->artisan('api-logs:prune --days=30')->assertSuccessful();

    expect(ApiRequestLog::count())->toBe(3);
});

test('prune with zero old logs reports zero deleted', function () {
    ApiRequestLog::factory()->count(2)->create(['created_at' => now()->subDays(1)]);

    $this->artisan('api-logs:prune --days=30')
        ->assertSuccessful()
        ->expectsOutputToContain('Deleted 0 API request log(s)');

    expect(ApiRequestLog::count())->toBe(2);
});

test('prune rejects invalid days value', function () {
    $this->artisan('api-logs:prune --days=0')->assertFailed();
});

test('prune deletes only logs at exact cutoff boundary', function () {
    Carbon::setTestNow(now());

    ApiRequestLog::factory()->create(['created_at' => now()->subDays(30)->subSecond()]);
    ApiRequestLog::factory()->create(['created_at' => now()->subDays(30)]);
    ApiRequestLog::factory()->create(['created_at' => now()->subDays(29)]);

    $this->artisan('api-logs:prune --days=30')->assertSuccessful();

    // Only the one strictly before the cutoff is deleted
    expect(ApiRequestLog::count())->toBe(2);

    Carbon::setTestNow(null);
});
