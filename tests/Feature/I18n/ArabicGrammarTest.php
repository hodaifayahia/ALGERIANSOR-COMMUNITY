<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Arabic grammar that depends on what fills a placeholder, so a translation that reads well for one value can be
 * wrong for another.
 */

/*
 * A unit noun agrees with the number before it: ثانية واحدة، ثانيتان، 3 ثوانٍ، 11 ثانيةً، 100 ثانية. "بعد :seconds ثانية"
 * is therefore wrong for most values (Retry-After counts down from 60 to 1, and ASR_ACCOUNT_PURGE_AFTER_DAYS is
 * configurable). A string names the unit before a number that varies instead ("الثواني المتبقية: :seconds",
 * "مهلة عدد أيامها :days"), as the validation messages do (ADR-020). Only a number fixed by the configuration may be
 * followed by its unit noun.
 */
$unitNouns = [
    'ثانية', 'ثانيتان', 'ثانيتين', 'ثوان',
    'دقيقة', 'دقيقتان', 'دقيقتين', 'دقائق',
    'ساعة', 'ساعتان', 'ساعتين', 'ساعات',
    'يوم', 'يومان', 'يومين', 'أيام',
    'أسبوع', 'أسبوعان', 'أسبوعين', 'أسابيع',
    'شهر', 'شهران', 'شهرين', 'أشهر', 'شهور',
    'سنة', 'سنتان', 'سنتين', 'سنوات', 'سنين',
    'عامان', 'عامين', 'أعوام',
];

/*
 * Catalogue path → key → where the fixed number comes from.
 */
$fixedNumbers = [
    'lang/ar/account.php' => [
        'mail.verify.expiry' => 'auth.verification.expire: 60 minutes',
        'mail.reset.expiry' => 'auth.passwords.users.expire: 60 minutes',
    ],
    'lang/ar.json' => [
        'This password reset link will expire in :count minutes.' => 'Laravel’s own reset e-mail, replaced by account.mail.reset: 60 minutes',
    ],
];

test('no Arabic string puts a unit noun after a number that varies', function (string $path) use ($unitNouns, $fixedNumbers): void {
    $placeholder = '(?:(?<![A-Za-z0-9_:]):[A-Za-z_][A-Za-z0-9_]*|\{\s*[A-Za-z_$][\w$.]*\s*\})';
    $unitNoun = '(?:'.implode('|', $unitNouns).')(?:\p{Mn}|ا)*(?!\p{L})';
    $problems = [];

    foreach (TranslationCatalog::flatten(TranslationCatalog::load($path)) as $key => $message) {
        if (! is_string($message) || isset($fixedNumbers[$path][(string) $key])) {
            continue;
        }

        if (preg_match("/{$placeholder}\\s*{$unitNoun}/u", $message) === 1) {
            $problems[] = "{$key}: {$message}";
        }
    }

    expect($problems)->toBeEmpty(sprintf(
        "%s puts a unit noun after a placeholder; name the unit before the number (\"الثواني المتبقية: :seconds\"):\n  %s",
        $path,
        implode(PHP_EOL.'  ', $problems),
    ));
})->with(fn (): array => TranslationCatalog::arabicCatalogues());

/*
 * Filament puts the plural model label after a verbal noun or a preposition in its Arabic strings ("تصدير :label",
 * "استعادة :label", "حذف نهائي لـ :label"), so a sound masculine plural takes the oblique case: "تصدير المستخدمين",
 * not "تصدير المستخدمون". The oblique form is also the usual one for titles, the sidebar and breadcrumbs.
 * A broken plural ending in ون (الفنون، الشؤون) is the same in every case and would be listed here.
 */
$sameInEveryCase = [];

test('Arabic plural model labels use the oblique case', function () use ($sameInEveryCase): void {
    $nominative = [];

    foreach (TranslationCatalog::phpGroup('ar', 'models') ?? [] as $model => $labels) {
        $plural = is_array($labels) ? ($labels['plural'] ?? null) : null;

        if (is_string($plural) && ! in_array($plural, $sameInEveryCase, true) && preg_match('/ون$/u', $plural) === 1) {
            $nominative[] = "models.{$model}.plural: {$plural}";
        }
    }

    expect($nominative)->toBeEmpty("Write these plural labels in the oblique case (ـين):\n  ".implode(PHP_EOL.'  ', $nominative));
});
