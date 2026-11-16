<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Arabic is the default locale. An Arabic catalogue whose strings are mostly Latin was copied from
 * another locale and never translated. Heuristic: at least 85 % of the strings that contain letters
 * must contain Arabic script, once placeholders, markup, URLs, e-mail addresses and colour codes are
 * removed. Brand names, acronyms and the native names of the other languages are not counted.
 */

$minimumArabicShare = 0.85;

$latinStringsAllowedInArabic = [
    'ASR', 'ALGERIANSOR', 'ALGERIANSOR COMMUNITY', 'SDG', 'SRFP', 'MFI', 'MC',
    // Language codes of the locale switcher (locale.short.fr / locale.short.en).
    'FR', 'EN',
    'Français', 'English', 'Lean Canvas', 'PDF', 'CSV', 'Excel', 'QR',
    'Email', 'YouTube', 'Facebook', 'X', 'Instagram', 'TikTok', 'LinkedIn', 'Google',
];

dataset('arabic catalogues', fn (): array => TranslationCatalog::arabicCatalogues());

test('the Arabic catalogue is mostly written in Arabic script', function (string $path) use ($minimumArabicShare, $latinStringsAllowedInArabic): void {
    $withLetters = 0;
    $latinOnly = [];

    foreach (TranslationCatalog::flatten(TranslationCatalog::load($path)) as $key => $message) {
        if (! is_string($message)) {
            continue;
        }

        $prose = TranslationCatalog::prose($message);

        if (! TranslationCatalog::hasLetters($prose) || in_array($prose, $latinStringsAllowedInArabic, true)) {
            continue;
        }

        $withLetters++;

        if (! TranslationCatalog::hasArabicScript($prose)) {
            $latinOnly[] = "{$key}: {$message}";
        }
    }

    $arabic = $withLetters - count($latinOnly);
    $required = (int) ceil($withLetters * $minimumArabicShare);

    expect($arabic)->toBeGreaterThanOrEqual($required, sprintf(
        "Only %d of the %d strings of %s contain Arabic script (minimum %d %%). Strings without Arabic script:\n  %s",
        $arabic,
        $withLetters,
        $path,
        $minimumArabicShare * 100,
        implode(PHP_EOL.'  ', $latinOnly),
    ));
})->with('arabic catalogues');
