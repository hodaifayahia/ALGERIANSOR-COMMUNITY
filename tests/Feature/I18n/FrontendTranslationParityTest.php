<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * The vue-i18n catalogues (resources/js/i18n/locales/<locale>/<namespace>.json, ADR-046) must exist for every locale
 * with the same namespace files, identical keys, no empty message and the same interpolations, and must be valid
 * vue-i18n messages. A missing locale directory or namespace fails (it never skips).
 */

/**
 * Flattened frontend catalogues keyed by locale (namespace prefix included); problems collects the directories
 * and files that are missing or invalid.
 *
 * @param  list<string>  $problems
 * @return array<string, array<array-key, mixed>>
 */
function frontendCatalogues(array &$problems = []): array
{
    $catalogues = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $directory = TranslationCatalog::frontendLocaleDirectory($locale);

        if (TranslationCatalog::frontendFiles($locale) === []) {
            $problems[] = "{$directory}/ has no namespace file.";

            continue;
        }

        try {
            $catalogues[$locale] = TranslationCatalog::flatten(TranslationCatalog::frontendCatalogue($locale));
        } catch (JsonException $exception) {
            $problems[] = "{$directory}/ holds invalid JSON: {$exception->getMessage()}";
        }
    }

    return $catalogues;
}

test('every locale has a valid frontend catalogue directory', function (): void {
    $problems = [];
    frontendCatalogues($problems);

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

test('the flat catalogues of Phase 1 are gone', function (): void {
    foreach (TranslationCatalog::LOCALES as $locale) {
        expect(TranslationCatalog::exists(TranslationCatalog::FRONTEND_DIRECTORY."/{$locale}.json"))
            ->toBeFalse("{$locale}.json was split into {$locale}/<namespace>.json files (ADR-046).");
    }
});

test('every locale has the same namespace files', function (): void {
    $namespaces = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $namespaces[$locale] = array_keys(TranslationCatalog::frontendFiles($locale));
    }

    expect($namespaces['ar'])->not->toBeEmpty()
        ->and($namespaces['fr'])->toBe($namespaces['ar'])
        ->and($namespaces['en'])->toBe($namespaces['ar']);
});

test('the frontend catalogues have the same keys', function (): void {
    $catalogues = frontendCatalogues();
    $keysByLocale = array_map(
        static fn (array $messages): array => array_map(strval(...), array_keys($messages)),
        $catalogues,
    );
    $allKeys = array_unique(array_merge(...array_values($keysByLocale)));
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $missing = array_diff($allKeys, $keysByLocale[$locale] ?? []);

        if ($missing !== []) {
            $problems[] = "{$locale}/ lacks: ".implode(', ', $missing);
        }
    }

    expect($catalogues)->toHaveCount(count(TranslationCatalog::LOCALES))
        ->and($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

test('the frontend catalogues have no empty message', function (): void {
    $problems = [];

    foreach (frontendCatalogues() as $locale => $messages) {
        foreach ($messages as $key => $message) {
            if (TranslationCatalog::isEmptyValue($message)) {
                $problems[] = "{$locale}/: {$key} is empty.";
            } elseif (! is_string($message)) {
                $problems[] = "{$locale}/: {$key} is not a string.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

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

    expect($catalogues)->toHaveKey('ar')
        ->and($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

test('frontend messages write a literal @ as {\'@\'}', function (): void {
    $problems = [];

    foreach (frontendCatalogues() as $locale => $messages) {
        foreach ($messages as $key => $message) {
            if (is_string($message) && TranslationCatalog::hasUnescapedAt($message)) {
                $problems[] = "{$locale}/: {$key} — vue-i18n reads @ as a linked message; write {'@'} instead.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});
