<?php

use App\Enums\MemberType;
use Symfony\Component\Finder\Finder;
use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * vue-i18n does not fail on a missing message: it prints the key path itself in the interface. Every key the
 * Inertia pages, layouts and components ask for must therefore name a message of the three catalogues of
 * resources/js/i18n/locales. Scanned: t('…'), t("…") and t(`…`) calls (and $t) and the keypath="…" attribute of
 * <I18nT>. A template literal must match at least one message once each ${…} stands for any text.
 */

/**
 * Message keys requested by resources/js (*.vue, *.ts), with the file and line of each request and the way it is
 * requested (`call` for t(…), `keypath` for the attribute).
 *
 * @return list<array{location: string, key: string, source: string}>
 */
$requestedMessageKeys = static function (): array {
    $root = TranslationCatalog::path('resources/js');

    if (! is_dir($root)) {
        return [];
    }

    $patterns = [
        // t('key'), t("key"), t(`key`) and $t(…), but not obj.t(…), split(…) or emit(…).
        'call' => <<<'REGEX'
        /(?<![\w$.])\$?t\(\s*(?:'([^'\\\r\n]+)'|"([^"\\\r\n]+)"|`([^`\\]+)`)/u
        REGEX,
        // <I18nT keypath="key">, but not the bound :keypath="expression".
        'keypath' => <<<'REGEX'
        /(?<![\w:@.-])keypath\s*=\s*"([^"]+)"/u
        REGEX,
    ];

    $finder = Finder::create()->files()->in($root)->name(['*.vue', '*.ts'])->notName('*.d.ts')->sortByName();
    $requests = [];

    foreach ($finder as $file) {
        $source = $file->getContents();
        $path = ltrim(str_replace(TranslationCatalog::path(), '', $file->getPathname()), '/');

        foreach ($patterns as $kind => $pattern) {
            preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

            foreach ($matches as $match) {
                $key = $match[1][0] ?? $match[2][0] ?? $match[3][0] ?? null;

                if (is_string($key)) {
                    $line = substr_count($source, "\n", 0, (int) $match[0][1]) + 1;
                    $requests[] = ['location' => "{$path}:{$line}", 'key' => $key, 'source' => $kind];
                }
            }
        }
    }

    return $requests;
};

/**
 * The message keys of one frontend catalogue (string leaves only), as a set.
 *
 * @return array<string, true>
 */
$catalogueMessages = static function (string $locale): array {
    $messages = TranslationCatalog::flatten(TranslationCatalog::load(TranslationCatalog::FRONTEND_DIRECTORY."/{$locale}.json"));

    return array_fill_keys(array_map(strval(...), array_keys(array_filter($messages, is_string(...)))), true);
};

/**
 * Whether a requested key names a message: as written, or with each ${…} of a template literal standing for any text.
 *
 * @param  array<string, true>  $messages
 */
$namesAMessage = static function (string $key, array $messages): bool {
    if (! str_contains($key, '${')) {
        return isset($messages[$key]);
    }

    $parts = preg_split('/\$\{[^}]*\}/u', $key) ?: [$key];
    $pattern = '/^'.implode('.+', array_map(static fn (string $part): string => preg_quote($part, '/'), $parts)).'$/u';

    foreach (array_keys($messages) as $message) {
        if (preg_match($pattern, (string) $message) === 1) {
            return true;
        }
    }

    return false;
};

test('the frontend asks vue-i18n only for messages that exist in every locale', function () use ($requestedMessageKeys, $catalogueMessages, $namesAMessage): void {
    $requests = $requestedMessageKeys();
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $messages = $catalogueMessages($locale);

        foreach ($requests as ['location' => $location, 'key' => $key]) {
            if (! $namesAMessage($key, $messages)) {
                $problems[] = "{$location}  {$key}  (no message in {$locale}.json)";
            }
        }
    }

    expect($requests)->not->toBeEmpty()
        ->and($problems)->toBeEmpty(
            "These keys name no message, so vue-i18n would print the key itself:\n  ".implode(PHP_EOL.'  ', $problems),
        );
});

test('the scan finds literal, template literal and keypath requests', function () use ($requestedMessageKeys): void {
    $requests = $requestedMessageKeys();
    $calls = array_column(array_filter($requests, static fn (array $request): bool => $request['source'] === 'call'), 'key');
    $isTemplate = static fn (string $key): bool => str_contains($key, '${');

    // Guards the guard: a broken pattern would otherwise let the test above pass without checking anything.
    expect(array_filter($calls, static fn (string $key): bool => ! $isTemplate($key)))->not->toBeEmpty()
        ->and(array_filter($calls, $isTemplate))->not->toBeEmpty()
        ->and(array_filter($requests, static fn (array $request): bool => $request['source'] === 'keypath'))->not->toBeEmpty();
});

test('every member type offered at registration has a description in every locale', function () use ($catalogueMessages): void {
    $problems = [];

    foreach (TranslationCatalog::LOCALES as $locale) {
        $messages = $catalogueMessages($locale);

        foreach (MemberType::cases() as $type) {
            if (! isset($messages["auth.register.member_types.{$type->value}"])) {
                $problems[] = "{$locale}.json lacks auth.register.member_types.{$type->value} (read by pages/auth/Register.vue).";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});
