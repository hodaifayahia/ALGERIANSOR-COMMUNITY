<?php

use Illuminate\Support\Arr;

/*
 * The account translation group (lang/{ar,fr,en}/account.php) and the strings of the Inertia pages
 * (resources/js/i18n/locales/<locale>/<namespace>.json, ADR-046) offer the same keys in the three languages, with no
 * empty value. A missing locale directory or a namespace file missing in one locale fails.
 */

/**
 * @return array<string, string>
 */
function flattenTranslations(mixed $translations): array
{
    expect($translations)->toBeArray();

    /** @var array<string, string> $flat */
    $flat = Arr::dot($translations);

    return $flat;
}

/**
 * The namespace files of a locale's vue-i18n catalogue, merged (namespace => messages).
 *
 * @return array<string, mixed>
 */
function pageStrings(string $locale): array
{
    $files = glob(resource_path("js/i18n/locales/{$locale}/*.json")) ?: [];

    expect($files)->not->toBeEmpty("resources/js/i18n/locales/{$locale}/ has no namespace file.");

    $catalogue = [];

    foreach ($files as $file) {
        $catalogue[basename($file, '.json')] = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    ksort($catalogue);

    return $catalogue;
}

it('offers the same account keys in Arabic, French and English', function (string $locale): void {
    $reference = flattenTranslations(require lang_path('ar/account.php'));
    $translation = flattenTranslations(require lang_path("{$locale}/account.php"));

    expect(array_keys($translation))->toEqualCanonicalizing(array_keys($reference))
        ->and(array_filter($translation, fn (mixed $value): bool => ! is_string($value) || trim($value) === ''))->toBe([]);
})->with(['ar', 'fr', 'en']);

it('offers the same page namespaces in Arabic, French and English', function (string $locale): void {
    expect(array_keys(pageStrings($locale)))->toBe(array_keys(pageStrings('ar')));
})->with(['ar', 'fr', 'en']);

it('offers the same page strings in Arabic, French and English', function (string $locale): void {
    // An empty namespace file ({}) is a stub that holds no message yet (Phase 3 contract §11.2).
    $withMessages = fn (array $catalogue): array => array_filter($catalogue, fn (mixed $messages): bool => $messages !== []);

    $reference = flattenTranslations($withMessages(pageStrings('ar')));
    $translation = flattenTranslations($withMessages(pageStrings($locale)));

    expect(array_keys($translation))->toEqualCanonicalizing(array_keys($reference))
        ->and(array_filter($translation, fn (mixed $value): bool => ! is_string($value) || trim($value) === ''))->toBe([]);
})->with(['ar', 'fr', 'en']);
