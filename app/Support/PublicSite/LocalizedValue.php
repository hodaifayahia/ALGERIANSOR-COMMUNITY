<?php

namespace App\Support\PublicSite;

use App\Enums\Locale;

/**
 * Resolution of translatable CMS values (`{ar, fr, en}` leaves) for a public page (contract §2.4, P3-E).
 *
 * Per translation leaf: (1) unless placeholders are shown in this environment, every locale value containing
 * `[TO FILL` is removed first (so a filled Arabic value replaces an unfilled French one); (2) the requested locale,
 * then Arabic, then the first remaining filled locale; (3) nothing left → null.
 */
final class LocalizedValue
{
    /**
     * Whether the value is a translation leaf: a non-empty array whose keys are all supported locale codes.
     */
    public static function isTranslations(mixed $value): bool
    {
        if (! is_array($value) || $value === []) {
            return false;
        }

        foreach (array_keys($value) as $key) {
            if (! is_string($key) || Locale::tryFrom($key) === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * The value with every translation leaf resolved (recursively). Plain strings pass through the placeholder rule.
     */
    public static function resolve(mixed $value, string $locale): mixed
    {
        if (self::isTranslations($value)) {
            return self::resolveWithLang($value, $locale)['text'] ?? null;
        }

        if (is_array($value)) {
            $resolved = [];

            foreach ($value as $key => $item) {
                $resolved[$key] = self::resolve($item, $locale);
            }

            return $resolved;
        }

        if (is_string($value) && ! PublicSiteMode::showsPlaceholders() && Placeholder::contains($value)) {
            return null;
        }

        return $value;
    }

    /**
     * The text of a translation leaf (or a plain string) and the locale it was taken from; null when nothing is filled.
     * A plain string is language-neutral (a name, a code): its `lang` is the requested locale.
     *
     * @return array{text: string, lang: string}|null
     */
    public static function resolveWithLang(mixed $value, string $locale): ?array
    {
        if (is_string($value)) {
            $value = [$locale => $value];
        }

        if (! is_array($value)) {
            return null;
        }

        $keepPlaceholders = PublicSiteMode::showsPlaceholders();
        $filled = [];

        foreach ($value as $code => $text) {
            if (! is_string($code) || ! is_string($text) || trim($text) === '') {
                continue;
            }

            if (! $keepPlaceholders && Placeholder::contains($text)) {
                continue;
            }

            $filled[$code] = $text;
        }

        foreach ([$locale, Locale::Ar->value] as $candidate) {
            if (isset($filled[$candidate])) {
                return ['text' => $filled[$candidate], 'lang' => $candidate];
            }
        }

        foreach ($filled as $code => $text) {
            return ['text' => $text, 'lang' => $code];
        }

        return null;
    }
}
