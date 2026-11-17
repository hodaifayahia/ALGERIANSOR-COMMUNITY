<?php

namespace Tests\Feature\I18n\Support;

use Illuminate\Support\Arr;

/**
 * Reads the translation catalogues for the I18n quality gates.
 *
 * Paths are resolved from the project root without the service container, because
 * Pest builds datasets before the application boots.
 */
final class TranslationCatalog
{
    /**
     * @var list<string>
     */
    public const LOCALES = ['ar', 'fr', 'en'];

    /**
     * Groups that ship with Laravel and laravel-lang. Everything else in lang/{locale} is application-owned.
     *
     * @var list<string>
     */
    public const FRAMEWORK_GROUPS = ['actions', 'auth', 'http-statuses', 'pagination', 'passwords', 'validation'];

    /**
     * vue-i18n catalogues: one JSON file per top-level namespace and locale, `<locale>/<namespace>.json` (ADR-046).
     */
    public const FRONTEND_DIRECTORY = 'resources/js/i18n/locales';

    /**
     * Relative path of a locale's frontend catalogue directory.
     */
    public static function frontendLocaleDirectory(string $locale): string
    {
        return self::FRONTEND_DIRECTORY.'/'.$locale;
    }

    /**
     * Relative paths of a locale's namespace files, keyed by namespace (file name), sorted.
     *
     * @return array<string, string>
     */
    public static function frontendFiles(string $locale): array
    {
        $files = [];

        foreach (glob(self::path(self::frontendLocaleDirectory($locale).'/*.json')) ?: [] as $file) {
            $files[basename($file, '.json')] = self::frontendLocaleDirectory($locale).'/'.basename($file);
        }

        ksort($files);

        return $files;
    }

    /**
     * A locale's namespaces merged into one message tree (namespace => messages), like resources/js/i18n/messages.
     * An empty namespace file (`{}`, a stub created before its owner adds messages) holds no message and is left out;
     * the namespace file parity is checked on frontendFiles().
     *
     * @return array<string, mixed>
     *
     * @throws \JsonException when a namespace file is malformed
     */
    public static function frontendCatalogue(string $locale): array
    {
        $catalogue = [];

        foreach (self::frontendFiles($locale) as $namespace => $path) {
            $messages = self::load($path);

            if ($messages !== []) {
                $catalogue[$namespace] = $messages;
            }
        }

        return $catalogue;
    }

    public static function path(string $relativePath = ''): string
    {
        $root = dirname(__DIR__, 4);

        return $relativePath === '' ? $root : $root.'/'.ltrim($relativePath, '/');
    }

    /**
     * Names of the PHP translation groups of a locale, sorted.
     *
     * @return list<string>
     */
    public static function phpGroups(string $locale): array
    {
        $groups = array_map(
            static fn (string $file): string => basename($file, '.php'),
            glob(self::path("lang/{$locale}/*.php")) ?: [],
        );

        sort($groups);

        return $groups;
    }

    /**
     * Every group that exists in at least one locale, except the framework groups.
     *
     * @return list<string>
     */
    public static function applicationGroups(): array
    {
        $groups = [];

        foreach (self::LOCALES as $locale) {
            array_push($groups, ...self::phpGroups($locale));
        }

        $groups = array_values(array_diff(array_unique($groups), self::FRAMEWORK_GROUPS));
        sort($groups);

        return $groups;
    }

    /**
     * The translations of one PHP group, or null when the file does not exist.
     *
     * @return array<array-key, mixed>|null
     */
    public static function phpGroup(string $locale, string $group): ?array
    {
        return self::exists("lang/{$locale}/{$group}.php") ? self::load("lang/{$locale}/{$group}.php") : null;
    }

    public static function exists(string $relativePath): bool
    {
        return is_file(self::path($relativePath));
    }

    /**
     * Loads a PHP or JSON catalogue (path relative to the project root).
     *
     * @return array<array-key, mixed>
     *
     * @throws \JsonException when a JSON catalogue is malformed
     */
    public static function load(string $relativePath): array
    {
        $path = self::path($relativePath);

        $translations = str_ends_with($path, '.json')
            ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR)
            : require $path;

        return is_array($translations) ? $translations : [];
    }

    /**
     * Dot-notation keys mapped to their leaf values; an empty array stays a leaf (and counts as empty).
     * Numeric keys such as http-statuses' "404" stay integers, as PHP stores them.
     *
     * @param  array<array-key, mixed>  $translations
     * @return array<array-key, mixed>
     */
    public static function flatten(array $translations): array
    {
        return Arr::dot($translations);
    }

    /**
     * Sorted dot-notation keys of a catalogue, as strings.
     *
     * @param  array<array-key, mixed>  $translations
     * @return list<string>
     */
    public static function keys(array $translations): array
    {
        $keys = array_map(strval(...), array_keys(self::flatten($translations)));
        sort($keys);

        return $keys;
    }

    public static function isEmptyValue(mixed $value): bool
    {
        return $value === [] || $value === null || (is_string($value) && trim($value) === '');
    }

    /**
     * Pattern of a Laravel replacement placeholder. Laravel substitutes ":name" anywhere in the line, so an
     * Arabic letter may precede it (the conjunction in "بين :min و:max"); a Latin word ("Note:value"),
     * a time ("10:30") or a URL ("https://") does not form a placeholder.
     */
    private const LARAVEL_PLACEHOLDER = '/(?<![A-Za-z0-9_:]):([A-Za-z_][A-Za-z0-9_]*)/u';

    /**
     * Laravel replacement placeholders of a message (":attribute"), lower-cased and sorted.
     * ":Attribute" and ":ATTRIBUTE" are case variants of the same placeholder.
     *
     * @return list<string>
     */
    public static function laravelPlaceholders(string $message): array
    {
        preg_match_all(self::LARAVEL_PLACEHOLDER, $message, $matches);

        return self::sortedUnique(array_map(strtolower(...), $matches[1]));
    }

    /**
     * vue-i18n interpolations of a message ("{name}", "{0}"), sorted. Literal interpolations such as {'@'} are ignored.
     *
     * @return list<string>
     */
    public static function vueI18nPlaceholders(string $message): array
    {
        preg_match_all('/\{\s*([A-Za-z_$][\w$.]*|\d+)\s*\}/u', $message, $matches);

        return self::sortedUnique($matches[1]);
    }

    /**
     * Whether a vue-i18n message uses "@" outside the linked-message syntax (@:key, @.modifier:key).
     * vue-i18n fails to compile such messages; a literal "@" must be written as {'@'}.
     */
    public static function hasUnescapedAt(string $message): bool
    {
        $withoutLiterals = (string) preg_replace("/\{\s*'[^']*'\s*\}/u", '', $message);

        return preg_match('/@(?![.:])/u', $withoutLiterals) === 1;
    }

    /**
     * The words of a message once placeholders, markup, URLs, e-mail addresses and colour codes are removed.
     */
    public static function prose(string $message): string
    {
        $patterns = [
            '/<[^>]+>/u',                                   // HTML tags
            '/&[a-z]+;|&#\d+;/iu',                          // HTML entities
            '/\bhttps?:\/\/\S+/u',                          // URLs
            '/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u',              // e-mail addresses
            '/#[0-9a-f]{3,8}\b/iu',                         // colour codes
            self::LARAVEL_PLACEHOLDER,                      // Laravel placeholders
            '/\{[^}]*\}/u',                                 // vue-i18n interpolations
        ];

        return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace($patterns, ' ', $message)));
    }

    public static function hasLetters(string $text): bool
    {
        return preg_match('/\p{L}/u', $text) === 1;
    }

    public static function hasArabicScript(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }

    /**
     * Relative paths of the Arabic catalogues: lang/ar/*.php, lang/ar.json and every frontend namespace file of ar.
     *
     * @return list<string>
     */
    public static function arabicCatalogues(): array
    {
        $paths = array_map(static fn (string $group): string => "lang/ar/{$group}.php", self::phpGroups('ar'));

        if (self::exists('lang/ar.json')) {
            $paths[] = 'lang/ar.json';
        }

        return [...$paths, ...array_values(self::frontendFiles('ar'))];
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    private static function sortedUnique(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }
}
