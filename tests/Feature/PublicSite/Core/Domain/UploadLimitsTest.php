<?php

use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

/*
 * One documented upload ceiling, 100 MB (the APK), for media-library and Livewire temporary uploads (contract §2.5,
 * ADR P3-P). Each field keeps its own smaller limit.
 */

test('media-library accepts files up to 100 MB', function (): void {
    expect(config('media-library.max_file_size'))->toBe(100 * 1024 * 1024);
});

test('Livewire temporary uploads accept 100 MB for 15 minutes', function (): void {
    expect(config('livewire.temporary_file_upload.rules'))->toBe(['required', 'file', 'max:102400'])
        ->and(FileUploadConfiguration::rules())->toBe(['required', 'file', 'max:102400'])
        ->and(config('livewire.temporary_file_upload.max_upload_time'))->toBe(15);
});

test('the published Livewire config is a full copy of the package config', function (): void {
    $package = require base_path('vendor/livewire/livewire/config/livewire.php');
    $published = require config_path('livewire.php');

    expect(array_keys($published))->toBe(array_keys($package))
        ->and(array_keys($published['temporary_file_upload']))->toBe(array_keys($package['temporary_file_upload']));

    $comparable = fn (array $config): array => array_diff_key($config, ['temporary_file_upload' => true]);

    // ASR changes: the 100 MB ceiling and upload time (above), the upload throttle and no SVG previews (security review).
    $asrKeys = ['rules' => true, 'max_upload_time' => true, 'middleware' => true, 'preview_mimes' => true];

    expect($comparable($published))->toEqual($comparable($package))
        ->and(array_diff_key($published['temporary_file_upload'], $asrKeys))
        ->toEqual(array_diff_key($package['temporary_file_upload'], $asrKeys));
});

test('temporary uploads are throttled and never previewed as SVG', function (): void {
    $package = require base_path('vendor/livewire/livewire/config/livewire.php');

    expect(config('livewire.temporary_file_upload.middleware'))->toBe('throttle:20,1')
        ->and(config('livewire.temporary_file_upload.preview_mimes'))
        ->toEqual(array_values(array_diff($package['temporary_file_upload']['preview_mimes'], ['svg'])));
});

test('every per-field limit stays under the ceiling', function (): void {
    foreach (['site_image_max_kb', 'photo_max_kb', 'hero_video_max_kb', 'report_max_kb', 'apk_max_kb'] as $key) {
        expect(config("asr.uploads.{$key}"))->toBeInt()->toBeLessThanOrEqual(102400);
    }

    expect(config('asr.uploads.apk_max_kb'))->toBe(102400);
});
