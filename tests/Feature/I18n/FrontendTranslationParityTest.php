<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * The vue-i18n catalogues of the public site (resources/js/i18n/locales/{ar,fr,en}.json) must have
 * identical keys, no empty message and the same interpolations, and must be valid vue-i18n messages.
 */

// Not static: Pest binds skip conditions to the test case.
$frontendCataloguesAreAbsent = function (): bool {
    foreach (TranslationCatalog::LOCALES as $locale) {
        if (TranslationCatalog::exists(TranslationCatalog::FRONTEND_DIRECTORY."/{$locale}.json")) {
            return false;
        }
    }

    return true;
};

$skipReason = 'resources/js/i18n/locales/{ar,fr,en}.json does not exist yet: the vue-i18n catalogues are created with the public shell.';

/**
 * Flattened frontend catalogues keyed by locale; problems collects the files that are missing or invalid.
 *
 * @param  list<string>  $problems
 * @return array<string, array<array-key, mixed>>
 */
function frontendCatalogues(array &$problems = []): array
{
    $catalogues = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $path = TranslationCatalog::FRONTEND_DIRECTORY."/{$locale}.json";

        if (! TranslationCatalog::exists($path)) {
            $problems[] = "{$path} is missing.";

            continue;
        }

        try {
            $catalogues[$locale] = TranslationCatalog::flatten(TranslationCatalog::load($path));
        } catch (JsonException $exception) {
            $problems[] = "{$path} is not valid JSON: {$exception->getMessage()}";
        }
    }

    return $catalogues;
}

test('every locale has a valid frontend catalogue', function (): void {
    $problems = [];

    frontendCatalogues($problems);

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->skip($frontendCataloguesAreAbsent, $skipReason);

test('the frontend catalogues have the same keys', function (): void {
    $catalogues = frontendCatalogues();
    $keysByLocale = array_map(
        static fn (array $messages): array => array_map(strval(...), array_keys($messages)),
        $catalogues,
    );
    $allKeys = array_unique(array_merge(...array_values($keysByLocale)));
    $problems = [];

    foreach ($keysByLocale as $locale => $keys) {
        $missing = array_diff($allKeys, $keys);

        if ($missing !== []) {
            $problems[] = "{$locale}.json lacks: ".implode(', ', $missing);
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->skip($frontendCataloguesAreAbsent, $skipReason);

test('the frontend catalogues have no empty message', function (): void {
    $problems = [];

    foreach (frontendCatalogues() as $locale => $messages) {
        foreach ($messages as $key => $message) {
            if (TranslationCatalog::isEmptyValue($message)) {
                $problems[] = "{$locale}.json: {$key} is empty.";
            } elseif (! is_string($message)) {
                $problems[] = "{$locale}.json: {$key} is not a string.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->skip($frontendCataloguesAreAbsent, $skipReason);

test('the frontend messages use the same interpolations in every locale', function (): void {
    $catalogues = frontendCatalogues();
    $problems = [];

    foreach (array_keys($catalogues['ar'] ?? []) as $key) {
        $placeholders = [];

        foreach (array_keys($catalogues) as $locale) {
            $message = $catalogues[$locale][$key] ?? null;

            if (! is_string($message)) {
                continue 2; // Missing keys are reported by the key parity test.
            }

            $placeholders[$locale] = implode(', ', TranslationCatalog::vueI18nPlaceholders($message));
        }

        if (count(array_unique($placeholders)) > 1) {
            $problems[] = "{$key}: ".implode(' | ', array_map(
                static fn (string $locale, string $names): string => "{$locale} {{$names}}",
                array_keys($placeholders),
                $placeholders,
            ));
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->skip($frontendCataloguesAreAbsent, $skipReason);

test('frontend messages write a literal @ as {\'@\'}', function (): void {
    $problems = [];

    foreach (frontendCatalogues() as $locale => $messages) {
        foreach ($messages as $key => $message) {
            if (is_string($message) && TranslationCatalog::hasUnescapedAt($message)) {
                $problems[] = "{$locale}.json: {$key} — vue-i18n reads @ as a linked message; write {'@'} instead.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
})->skip($frontendCataloguesAreAbsent, $skipReason);
