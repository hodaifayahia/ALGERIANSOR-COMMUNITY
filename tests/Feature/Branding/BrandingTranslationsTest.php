<?php

use Illuminate\Support\Arr;

/*
 * lang/{ar,fr,en}/branding.php.
 */

test('the branding translations have identical keys in Arabic, French and English', function (): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $keys[$locale] = array_keys(Arr::dot(require lang_path("{$locale}/branding.php")));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
});

test('no branding translation is left empty', function (string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/branding.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/branding.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('');
    }
})->with(['ar', 'fr', 'en']);
