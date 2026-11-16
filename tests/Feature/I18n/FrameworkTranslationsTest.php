<?php

use Illuminate\Support\Facades\Validator;
use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Framework translations (Laravel + laravel-lang, reviewed by hand): every English line is translated
 * in Arabic and French with the same placeholders, and validation messages name the fields with the
 * labels of models.attributes.
 */

dataset('framework groups', TranslationCatalog::FRAMEWORK_GROUPS);

/**
 * Flattened framework group without validation's "custom" example lines.
 *
 * @return array<array-key, mixed>
 */
function frameworkLines(string $locale, string $group): array
{
    return array_filter(
        TranslationCatalog::flatten(TranslationCatalog::phpGroup($locale, $group) ?? []),
        static fn (int|string $key): bool => ! str_starts_with((string) $key, 'custom.'),
        ARRAY_FILTER_USE_KEY,
    );
}

test('the framework group exists in every locale', function (string $group): void {
    foreach (TranslationCatalog::LOCALES as $locale) {
        expect(TranslationCatalog::path("lang/{$locale}/{$group}.php"))->toBeFile("lang/{$locale}/{$group}.php is missing.");
    }
})->with('framework groups');

test('Arabic and French translate every English line of the framework group', function (string $group): void {
    $english = array_keys(frameworkLines('en', $group));
    $problems = [];

    foreach (['ar', 'fr'] as $locale) {
        $missing = array_diff($english, array_keys(frameworkLines($locale, $group)));

        if ($missing !== []) {
            $problems[] = "lang/{$locale}/{$group}.php lacks: ".implode(', ', $missing);
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('framework groups');

test('the Arabic and French framework groups have the same keys', function (string $group): void {
    expect(array_keys(frameworkLines('fr', $group)))->toEqualCanonicalizing(array_keys(frameworkLines('ar', $group)));
})->with('framework groups');

test('the framework group has no empty translation', function (string $group): void {
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        foreach (frameworkLines($locale, $group) as $key => $value) {
            if (TranslationCatalog::isEmptyValue($value) && $key !== 'attributes') {
                $problems[] = "lang/{$locale}/{$group}.php: {$key} is empty.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('framework groups');

test('framework translations keep the placeholders of the English line', function (string $group): void {
    $problems = [];

    foreach (frameworkLines('en', $group) as $key => $english) {
        if (! is_string($english)) {
            continue;
        }

        $expected = TranslationCatalog::laravelPlaceholders($english);

        foreach (['ar', 'fr'] as $locale) {
            $translation = frameworkLines($locale, $group)[$key] ?? null;

            if (is_string($translation) && TranslationCatalog::laravelPlaceholders($translation) !== $expected) {
                $problems[] = "{$locale}: {$group}.{$key} must use [".implode(', ', $expected).']: '.$translation;
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('framework groups');

test('the Arabic and French JSON translations cover the same source strings', function (): void {
    $arabic = TranslationCatalog::load('lang/ar.json');
    $french = TranslationCatalog::load('lang/fr.json');

    expect(array_keys($french))->toEqualCanonicalizing(array_keys($arabic))
        ->and(array_filter($arabic, TranslationCatalog::isEmptyValue(...)))->toBeEmpty('lang/ar.json has empty translations.')
        ->and(array_filter($french, TranslationCatalog::isEmptyValue(...)))->toBeEmpty('lang/fr.json has empty translations.');
});

test('the JSON translations keep the placeholders of their source string', function (string $locale): void {
    $problems = [];

    foreach (TranslationCatalog::load("lang/{$locale}.json") as $source => $translation) {
        $expected = TranslationCatalog::laravelPlaceholders((string) $source);

        if (is_string($translation) && TranslationCatalog::laravelPlaceholders($translation) !== $expected) {
            $problems[] = "{$source} → {$translation}";
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with(['ar', 'fr']);

test('validation messages name the fields with the shared model labels', function (string $locale): void {
    app()->setLocale($locale);

    $labels = trans('models.attributes');

    expect($labels)->toBeArray()
        ->and(count((array) $labels))->toBeGreaterThan(0);

    foreach ((array) $labels as $attribute => $label) {
        expect(trans("validation.attributes.{$attribute}"))->toBe($label);
    }
})->with(TranslationCatalog::LOCALES);

test('a missing required field is reported in natural Arabic', function (): void {
    app()->setLocale('ar');

    $errors = Validator::make(['email' => 'not-an-email'], [
        'name_ar' => ['required'],
        'email' => ['email'],
        'faculty_id' => ['required'],
    ])->errors();

    expect($errors->first('name_ar'))->toBe('حقل '.trans('models.attributes.name_ar').' مطلوب.')
        ->and($errors->first('email'))->toBe('يجب أن يكون حقل '.trans('models.attributes.email').' عنوان بريد إلكتروني صالحًا.')
        ->and($errors->first('faculty_id'))->toBe('حقل الكلية مطلوب.');
});
