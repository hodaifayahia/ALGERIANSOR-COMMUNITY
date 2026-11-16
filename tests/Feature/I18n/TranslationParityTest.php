<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Every application translation group (lang/{locale}/*.php except the framework groups) must be
 * complete in Arabic, French and English: same keys, no empty value and the same placeholders,
 * so that no locale ever falls back to another language or shows a raw key.
 */

dataset('application groups', fn (): array => TranslationCatalog::applicationGroups());

test('the group has the same keys in Arabic, French and English', function (string $group): void {
    $keysByLocale = [];
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $translations = TranslationCatalog::phpGroup($locale, $group);

        if ($translations === null) {
            $problems[] = "lang/{$locale}/{$group}.php is missing.";

            continue;
        }

        $keysByLocale[$locale] = TranslationCatalog::keys($translations);
    }

    $allKeys = array_unique(array_merge(...array_values($keysByLocale)));

    foreach ($keysByLocale as $locale => $keys) {
        $missing = array_diff($allKeys, $keys);

        if ($missing !== []) {
            $problems[] = "lang/{$locale}/{$group}.php lacks: ".implode(', ', $missing);
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('application groups');

test('the group has no empty translation', function (string $group): void {
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        foreach (TranslationCatalog::flatten(TranslationCatalog::phpGroup($locale, $group) ?? []) as $key => $value) {
            if (TranslationCatalog::isEmptyValue($value)) {
                $problems[] = "lang/{$locale}/{$group}.php: {$key} is empty.";
            } elseif (! is_string($value)) {
                $problems[] = "lang/{$locale}/{$group}.php: {$key} is not a string.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('application groups');

test('the group uses the same placeholders in every locale', function (string $group): void {
    $catalogues = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $catalogues[$locale] = TranslationCatalog::flatten(TranslationCatalog::phpGroup($locale, $group) ?? []);
    }

    $problems = [];

    foreach (array_keys($catalogues['ar']) as $key) {
        $placeholders = [];

        foreach (TranslationCatalog::LOCALES as $locale) {
            $message = $catalogues[$locale][$key] ?? null;

            if (! is_string($message)) {
                continue 2; // Missing keys are reported by the key parity test.
            }

            $placeholders[$locale] = implode(', ', TranslationCatalog::laravelPlaceholders($message));
        }

        if (count(array_unique($placeholders)) > 1) {
            $problems[] = "{$group}.{$key}: ".implode(' | ', array_map(
                static fn (string $locale, string $names): string => "{$locale} [{$names}]",
                array_keys($placeholders),
                $placeholders,
            ));
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->with('application groups');
