<?php

use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $path = storage_path('app/generated-docs/api-studio-api-creation-guide.docx');
    if (file_exists($path)) {
        unlink($path);
    }
});

test('docs:generate-api-guide command exits successfully', function () {
    expect(Artisan::call('docs:generate-api-guide'))->toBe(0);
});

test('docs:generate-api-guide creates the docx file', function () {
    Artisan::call('docs:generate-api-guide');

    expect(file_exists(storage_path('app/generated-docs/api-studio-api-creation-guide.docx')))->toBeTrue();
});

test('docs:generate-api-guide produces a non-empty docx file', function () {
    Artisan::call('docs:generate-api-guide');

    expect(filesize(storage_path('app/generated-docs/api-studio-api-creation-guide.docx')))->toBeGreaterThan(0);
});

test('docs:generate-api-guide produces a valid docx zip file', function () {
    Artisan::call('docs:generate-api-guide');

    $handle = fopen(storage_path('app/generated-docs/api-studio-api-creation-guide.docx'), 'rb');
    $magic = fread($handle, 2);
    fclose($handle);

    // DOCX files are ZIP archives starting with PK magic bytes
    expect($magic)->toBe('PK');
});

test('docs:generate-api-guide creates the assets directory', function () {
    Artisan::call('docs:generate-api-guide');

    expect(is_dir(storage_path('app/generated-docs/assets/visitor-management')))->toBeTrue();
});

test('docs:generate-api-guide handles missing screenshot images gracefully', function () {
    $testImage = storage_path('app/generated-docs/assets/visitor-management/product-positioning.png');
    expect(file_exists($testImage))->toBeFalse();

    $exitCode = Artisan::call('docs:generate-api-guide');

    expect($exitCode)->toBe(0);
    expect(file_exists(storage_path('app/generated-docs/api-studio-api-creation-guide.docx')))->toBeTrue();
});

test('docs:generate-api-guide inserts a real image when one exists in the assets folder', function () {
    $assetsPath = storage_path('app/generated-docs/assets/visitor-management');
    $testImagePath = $assetsPath.'/product-positioning.png';

    // Create a minimal valid 1x1 PNG to test image insertion
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    file_put_contents($testImagePath, $png);

    $exitCode = Artisan::call('docs:generate-api-guide');

    expect($exitCode)->toBe(0);
    expect(filesize(storage_path('app/generated-docs/api-studio-api-creation-guide.docx')))->toBeGreaterThan(0);

    unlink($testImagePath);
});
