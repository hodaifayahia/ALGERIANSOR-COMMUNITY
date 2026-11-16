<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

test('Laravel placeholders are extracted case-insensitively', function (string $message, array $placeholders): void {
    expect(TranslationCatalog::laravelPlaceholders($message))->toBe($placeholders);
})->with([
    'attribute and values' => ['The :attribute field must be one of: :values.', ['attribute', 'values']],
    'capitalised variant' => [':Attribute must match :attribute.', ['attribute']],
    'arabic message' => ['حقل :attribute يجب أن يكون بين :min و :max.', ['attribute', 'max', 'min']],
    'arabic conjunction attached to the placeholder' => ['بين :min و:max', ['max', 'min']],
    'latin word followed by a colon' => ['Note:value', []],
    'time of day' => ['Starts at 10:30.', []],
    'url' => ['See https://example.com.', []],
    'none' => ['Hello!', []],
]);

test('vue-i18n interpolations are extracted without the literal ones', function (string $message, array $placeholders): void {
    expect(TranslationCatalog::vueI18nPlaceholders($message))->toBe($placeholders);
})->with([
    'named' => ['Hello {name}, you have {count} messages', ['count', 'name']],
    'list' => ['{0} of {1}', ['0', '1']],
    'literal at sign' => ["contact{'@'}univ-ghardaia.dz", []],
    'none' => ['مرحبًا', []],
]);

test('an @ outside the linked-message syntax is reported for vue-i18n', function (string $message, bool $unescaped): void {
    expect(TranslationCatalog::hasUnescapedAt($message))->toBe($unescaped);
})->with([
    'e-mail address' => ['Write to contact@univ-ghardaia.dz', true],
    'literal interpolation' => ["Write to contact{'@'}univ-ghardaia.dz", false],
    'linked message' => ['@:common.save', false],
    'linked message with modifier' => ['@.lower:common.save', false],
    'no at sign' => ['Save', false],
]);

test('prose keeps the words and drops placeholders, markup, addresses and colour codes', function (string $message, string $prose): void {
    expect(TranslationCatalog::prose($message))->toBe($prose);
})->with([
    ['حقل :attribute مطلوب.', 'حقل مطلوب.'],
    ['&laquo; السابق', 'السابق'],
    ['<strong>{count}</strong>', ''],
    ['contact@univ-ghardaia.dz', ''],
    ['#0E7C86', ''],
    ['https://univ-ghardaia.edu.dz', ''],
]);

test('arabic script detection ignores Latin letters', function (): void {
    expect(TranslationCatalog::hasArabicScript('منصة ASR'))->toBeTrue()
        ->and(TranslationCatalog::hasArabicScript('ALGERIANSOR COMMUNITY'))->toBeFalse()
        ->and(TranslationCatalog::hasLetters('12:30 - 45%'))->toBeFalse();
});

test('flattening keeps empty arrays as empty leaves', function (): void {
    $flattened = TranslationCatalog::flatten(['a' => ['b' => 'x', 'c' => []], '200' => 'OK']);

    expect($flattened)->toBe(['a.b' => 'x', 'a.c' => [], '200' => 'OK'])
        ->and(TranslationCatalog::isEmptyValue($flattened['a.c']))->toBeTrue()
        ->and(TranslationCatalog::isEmptyValue('  '))->toBeTrue()
        ->and(TranslationCatalog::isEmptyValue('x'))->toBeFalse();
});
