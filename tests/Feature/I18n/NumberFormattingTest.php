<?php

use App\Enums\Locale;
use Illuminate\Support\Number;

/*
 * Numbers follow the interface language and always use Latin digits in Arabic (as written in Algeria and on the public
 * site), whatever the ICU version of the server: plain `ar` gives Arabic-Indic digits with older ICU releases.
 */

it('maps each language to its number locale', function (Locale $locale, string $numberLocale): void {
    expect($locale->numberLocale())->toBe($numberLocale);
})->with([
    'Arabic' => [Locale::Ar, 'ar@numbers=latn'],
    'French' => [Locale::Fr, 'fr'],
    'English' => [Locale::En, 'en'],
]);

it('formats numbers with Latin digits in Arabic', function (): void {
    app()->setLocale('ar');

    expect(Number::defaultLocale())->toBe('ar@numbers=latn')
        ->and(Number::format(1234))->toMatch('/^1\D?234$/u')
        ->and(Number::format(100, precision: 2))->not->toMatch('/[\x{0660}-\x{0669}]/u');
});

it('switches the number format with the interface language', function (): void {
    app()->setLocale('fr');
    expect(Number::defaultLocale())->toBe('fr');

    app()->setLocale('en');
    expect(Number::defaultLocale())->toBe('en')
        ->and(Number::format(1234.5, precision: 1))->toBe('1,234.5');
});
