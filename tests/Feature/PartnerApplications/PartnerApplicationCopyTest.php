<?php

use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * Catalogues of the public partner form and the copy rules of the Phase 2 contract (§7.7, gate check §12.9): the
 * strings describe platform mechanics only, so they name no company (ALGERIANSOR) and contain no number outside
 * placeholders (no counts, response times, deadlines or dates).
 */

/** The keys of legal.json that Phase 2 adds (the earlier legal text is Phase 1 copy). */
const PHASE_2_LEGAL_KEYS = [
    'privacy.institutions_heading',
    'privacy.institutions_text',
    'privacy.partners_heading',
    'privacy.partners_data',
    'privacy.partners_purpose',
    'privacy.partners_retention_rejected',
    'privacy.partners_retention_pending',
    'privacy.partners_retention_approved',
    'privacy.partners_withdraw',
];

/**
 * Every string of the partner-form catalogues of one locale, keyed by "file: key".
 *
 * @return array<string, string>
 */
function partnerFormStrings(string $locale): array
{
    $strings = [];

    foreach (TranslationCatalog::flatten(TranslationCatalog::load("lang/{$locale}/become-partner.php")) as $key => $message) {
        $strings["become-partner.php: {$key}"] = (string) $message;
    }

    foreach (TranslationCatalog::flatten(TranslationCatalog::load("resources/js/i18n/locales/{$locale}/partners.json")) as $key => $message) {
        $strings["partners.json: {$key}"] = (string) $message;
    }

    $legal = TranslationCatalog::flatten(TranslationCatalog::load("resources/js/i18n/locales/{$locale}/legal.json"));

    foreach (PHASE_2_LEGAL_KEYS as $key) {
        $strings["legal.json: {$key}"] = (string) ($legal[$key] ?? '');
    }

    return $strings;
}

it('has the same partner-form keys in every locale', function (): void {
    $keys = fn (string $locale): array => array_keys(partnerFormStrings($locale));

    expect($keys('fr'))->toBe($keys('ar'))
        ->and($keys('en'))->toBe($keys('ar'));
});

it('fills every partner-form string', function (string $locale): void {
    $empty = array_keys(array_filter(partnerFormStrings($locale), fn (string $message): bool => trim($message) === ''));

    expect($empty)->toBe([]);
})->with(TranslationCatalog::LOCALES);

it('makes no claim about the company and quotes no number', function (string $locale): void {
    $problems = [];

    foreach (partnerFormStrings($locale) as $key => $message) {
        $withoutPlaceholders = (string) preg_replace(['/\{\s*[A-Za-z_$][\w$.]*\s*\}/u', '/(?<![A-Za-z0-9_:]):[A-Za-z_][A-Za-z0-9_]*/u'], '', $message);

        if (stripos($message, 'ALGERIANSOR') !== false) {
            $problems[] = "{$key}: names the company";
        }

        if (preg_match('/[0-9٠-٩]/u', $withoutPlaceholders) === 1) {
            $problems[] = "{$key}: contains a number";
        }

        if (str_contains($message, '[TO FILL')) {
            $problems[] = "{$key}: placeholder text";
        }
    }

    expect($problems)->toBe([]);
})->with(TranslationCatalog::LOCALES);

it('promises neither a withdrawal at any time nor a reply to every application', function (string $locale): void {
    /*
     * The withdrawal link expires after `withdraw_link_days` while a pending application is kept up to
     * `pending_retention_days`, and an application nobody reviews expires without any e-mail: the copy may promise
     * neither (contract D22, §7.7).
     */
    $forbiddenPhrases = [
        'ar' => ['في أي وقت', 'كل طلب', 'يردّون', 'يردون', 'يردّ عليه'],
        'fr' => ['à tout moment', 'chaque demande', 'répondront', 'répondent'],
        'en' => ['at any time', 'every application', 'reply'],
    ][$locale];
    $problems = [];

    foreach (partnerFormStrings($locale) as $key => $message) {
        foreach ($forbiddenPhrases as $phrase) {
            if (mb_stripos($message, $phrase) !== false) {
                $problems[] = "{$key}: {$phrase}";
            }
        }
    }

    expect($problems)->toBe([]);
})->with(TranslationCatalog::LOCALES);

it('addresses the applicant in the plural polite form in the Arabic server messages and form', function (): void {
    $singularForms = ['اكتب', 'اترك', 'أدخل', 'اختر', 'وافق', 'أعد', 'موافقتك', 'طلبك', 'بريدك'];
    $problems = [];

    foreach (partnerFormStrings('ar') as $key => $message) {
        foreach ($singularForms as $word) {
            if (preg_match('/(?<!\p{L})'.$word.'(?!\p{L})/u', (string) $message) === 1) {
                $problems[] = "{$key}: {$word}";
            }
        }
    }

    expect($problems)->toBe([]);
});

it('translates the server messages of the partner form in every locale', function (string $locale): void {
    foreach (['validation.rate_limited', 'flash.submitted', 'mail.received.subject', 'mail.new.subject', 'notifications.new.title'] as $key) {
        expect(__("become-partner.{$key}", [], $locale))->not->toBe("become-partner.{$key}");
    }
})->with(TranslationCatalog::LOCALES);
