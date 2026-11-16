<?php

use Illuminate\Support\Arr;

/*
 * The account translation group (lang/{ar,fr,en}/account.php) and the strings of the Inertia pages
 * (resources/js/i18n/locales/{ar,fr,en}.json) offer the same keys in the three languages, with no empty value.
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

it('offers the same account keys in Arabic, French and English', function (string $locale): void {
    $reference = flattenTranslations(require lang_path('ar/account.php'));
    $translation = flattenTranslations(require lang_path("{$locale}/account.php"));

    expect(array_keys($translation))->toEqualCanonicalizing(array_keys($reference))
        ->and(array_filter($translation, fn (mixed $value): bool => ! is_string($value) || trim($value) === ''))->toBe([]);
})->with(['ar', 'fr', 'en']);

it('offers the same page strings in Arabic, French and English', function (string $locale): void {
    $read = fn (string $code): array => flattenTranslations(json_decode(
        (string) file_get_contents(resource_path("js/i18n/locales/{$code}.json")),
        true,
        512,
        JSON_THROW_ON_ERROR,
    ));

    $reference = $read('ar');
    $translation = $read($locale);

    expect(array_keys($translation))->toEqualCanonicalizing(array_keys($reference))
        ->and(array_filter($translation, fn (mixed $value): bool => ! is_string($value) || trim($value) === ''))->toBe([]);
})->with(['ar', 'fr', 'en']);
