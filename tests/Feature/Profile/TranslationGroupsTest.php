<?php

use Illuminate\Support\Arr;

/*
 * The translation groups of the onboarding, the profile, the privacy page and the hubs
 * (lang/{ar,fr,en}/{onboarding,profile,privacy,dashboard}.php).
 */

dataset('member area groups', ['onboarding', 'profile', 'privacy', 'dashboard']);

test('member area groups have identical keys in Arabic, French and English', function (string $group): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $keys[$locale] = array_keys(Arr::dot(require lang_path("{$locale}/{$group}.php")));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
})->with('member area groups');

test('no member area translation is left empty', function (string $group, string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/{$group}.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/{$group}.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('', "{$locale}/{$group}.{$key} is empty");
    }
})->with('member area groups')->with(['ar', 'fr', 'en']);

test('placeholders are the same in every language', function (string $group): void {
    $placeholders = static function (string $locale) use ($group): array {
        $found = [];

        foreach (Arr::dot(require lang_path("{$locale}/{$group}.php")) as $key => $value) {
            preg_match_all('/:([a-z_]+)/', (string) $value, $matches);
            $found[$key] = collect($matches[1])->unique()->sort()->values()->all();
        }

        return $found;
    };

    $arabic = $placeholders('ar');

    expect($placeholders('fr'))->toBe($arabic)
        ->and($placeholders('en'))->toBe($arabic);
})->with('member area groups');
