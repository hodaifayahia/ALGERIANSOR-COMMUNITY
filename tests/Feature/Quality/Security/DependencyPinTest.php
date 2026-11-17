<?php

/*
 * chillerlan/php-qrcode pinned as a direct dependency (Phase 9 contract §7.7, ADR-095 note): ^5.0.5, locked at 5.0.5.
 */

it('pins the QR code library', function (): void {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
    $lock = json_decode((string) file_get_contents(base_path('composer.lock')), true, flags: JSON_THROW_ON_ERROR);

    $locked = collect($lock['packages'])->firstWhere('name', 'chillerlan/php-qrcode');

    expect($composer['require']['chillerlan/php-qrcode'] ?? null)->toBe('^5.0.5')
        ->and($locked['version'] ?? null)->toBe('5.0.5');
});
