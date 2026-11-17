<?php

use App\Enums\HelpGuide;
use App\Enums\Locale;

/**
 * Phase 11 contract §12 / §14 (p11-content): the help Markdown files and their lang metadata.
 *
 * @return array<string, string> label => absolute path, for every guide and quick-start file of one locale
 */
function helpContentFiles(Locale $locale): array
{
    $files = [];

    foreach (HelpGuide::cases() as $guide) {
        $files[$guide->slug()] = $guide->file($locale);

        if ($guide->hasPrintSheet()) {
            $files['quick-start/'.$guide->slug()] = $guide->quickStartFile($locale);
        }
    }

    return $files;
}

/**
 * @return array{h2: int, h3: int}
 */
function helpHeadingCounts(string $markdown): array
{
    return [
        'h2' => preg_match_all('/^## \S/mu', $markdown),
        'h3' => preg_match_all('/^### \S/mu', $markdown),
    ];
}

/**
 * @return list<string> every Markdown link target of the document
 */
function helpLinkTargets(string $markdown): array
{
    preg_match_all('/\]\(([^)\s]*)\)/u', $markdown, $matches);

    return $matches[1];
}

function helpWordCount(string $markdown): int
{
    return preg_match_all('/[\p{L}\p{N}]+(?:[’\'\-][\p{L}\p{N}]+)*/u', $markdown);
}

/**
 * Words naming features dropped by the roadmap (courses, mentorship, support tickets, biometric login, AI, tours).
 *
 * @return array<string, list<string>> locale => regular expressions
 */
function helpForbiddenPatterns(): array
{
    return [
        'ar' => ['/مقرر/u', '/مرشد/u', '/تذكرة دعم/u', '/بصمة/u', '/ذكاء اصطناعي/u', '/جولة تعريفية/u'],
        'fr' => ['/cours en ligne/iu', '/ticket de support/iu', '/empreinte digitale/iu', '/biom[ée]tri/iu', '/intelligence artificielle/iu', '/visite guidée/iu'],
        'en' => ['/\bcourses?\b/iu', '/support ticket/iu', '/fingerprint/iu', '/biometric/iu', '/artificial intelligence/iu', '/guided tour/iu'],
    ];
}

it('ships every guide and quick-start sheet in the three locales', function (): void {
    foreach (Locale::cases() as $locale) {
        $files = helpContentFiles($locale);

        expect($files)->toHaveCount(21);

        foreach ($files as $label => $path) {
            expect(is_file($path))->toBeTrue("{$locale->value}/{$label}.md is missing")
                ->and(trim((string) file_get_contents($path)))->not->toBe('', "{$locale->value}/{$label}.md is empty");
        }
    }
});

it('uses plain Markdown: no H1, no raw HTML, at least two sections and an intro first', function (): void {
    foreach (Locale::cases() as $locale) {
        foreach (helpContentFiles($locale) as $label => $path) {
            $markdown = (string) file_get_contents($path);
            $where = "{$locale->value}/{$label}.md";

            expect($markdown)->not->toMatch('/^#(?!#)/mu', "{$where} has an H1")
                ->and($markdown)->not->toMatch('/<\/?[a-zA-Z!][^>]*>/u', "{$where} contains raw HTML")
                ->and(helpHeadingCounts($markdown)['h2'])->toBeGreaterThanOrEqual(2, "{$where} needs two ## sections")
                ->and(ltrim($markdown))->not->toStartWith('#', "{$where} must start with an intro")
                ->and($markdown)->not->toContain('[TO FILL]')
                ->and($markdown)->not->toContain('يُكتب محتوى هذا الدليل قريبًا');
        }
    }
});

it('ends every topic guide with the frequently asked questions section', function (): void {
    $faqHeadings = [
        'ar' => '## الأسئلة الشائعة',
        'fr' => '## Questions fréquentes',
        'en' => '## Frequently asked questions',
    ];

    foreach (Locale::cases() as $locale) {
        foreach (HelpGuide::topics() as $guide) {
            $markdown = (string) file_get_contents($guide->file($locale));
            $faq = mb_strrpos($markdown, $faqHeadings[$locale->value]."\n");
            $where = "{$locale->value}/{$guide->slug()}.md";

            expect($faq)->not->toBeFalse("{$where} has no FAQ section");

            $tail = mb_substr($markdown, (int) $faq);

            expect(preg_match_all('/^## /mu', $tail))->toBe(1, "{$where}: the FAQ must be the last section")
                ->and(preg_match_all('/^### \S/mu', $tail))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6);
        }
    }
});

it('keeps an identical heading structure across the three locales', function (): void {
    $arabic = array_map(
        fn (string $path): array => helpHeadingCounts((string) file_get_contents($path)),
        helpContentFiles(Locale::Ar),
    );

    foreach ([Locale::Fr, Locale::En] as $locale) {
        foreach (helpContentFiles($locale) as $label => $path) {
            expect(helpHeadingCounts((string) file_get_contents($path)))
                ->toBe($arabic[$label], "{$locale->value}/{$label}.md headings differ from Arabic");
        }
    }
});

it('links only to internal platform paths in the reader\'s locale', function (): void {
    $panels = '(?:student|teacher|admin|partner)';
    $public = '(?:help(?:/[a-z-]+)?|contact|app|verify|privacy|cookies)';

    foreach (Locale::cases() as $locale) {
        $prefix = $locale === Locale::Ar ? '' : '/'.$locale->value;
        $allowed = '#^(?:/'.$panels.'|'.preg_quote($prefix, '#').'/'.$public.')$#';

        foreach (helpContentFiles($locale) as $label => $path) {
            foreach (helpLinkTargets((string) file_get_contents($path)) as $target) {
                expect($target)->toMatch($allowed, "{$locale->value}/{$label}.md links to {$target}");

                if (preg_match('#/help/([a-z-]+)$#', $target, $slug) === 1) {
                    expect(HelpGuide::fromSlug($slug[1]))->not->toBeNull("{$locale->value}/{$label}.md links to an unknown guide {$target}");
                }
            }
        }
    }
});

it('keeps every quick-start sheet to one printed page', function (): void {
    foreach (Locale::cases() as $locale) {
        foreach (HelpGuide::roleGuides() as $guide) {
            $markdown = (string) file_get_contents($guide->quickStartFile($locale));

            expect(helpWordCount($markdown))->toBeLessThanOrEqual(230, "{$locale->value}/quick-start/{$guide->slug()}.md is too long");
        }
    }
});

it('never mentions features dropped by the roadmap', function (): void {
    foreach (Locale::cases() as $locale) {
        foreach (helpContentFiles($locale) as $label => $path) {
            $markdown = (string) file_get_contents($path);

            foreach (helpForbiddenPatterns()[$locale->value] as $pattern) {
                expect($markdown)->not->toMatch($pattern, "{$locale->value}/{$label}.md mentions {$pattern}");
            }
        }

        foreach (HelpGuide::cases() as $guide) {
            $text = __("help.guides.{$guide->value}.title", [], $locale->value).' '.__("help.guides.{$guide->value}.summary", [], $locale->value);

            foreach (helpForbiddenPatterns()[$locale->value] as $pattern) {
                expect($text)->not->toMatch($pattern);
            }
        }
    }
});

it('has a title, summary and keywords for every guide with identical keys in ar, fr and en', function (): void {
    $keys = [];

    foreach (Locale::cases() as $locale) {
        $guides = require lang_path($locale->value.'/help.php');

        expect($guides)->toHaveKey('guides');

        $keys[$locale->value] = array_keys($guides['guides']);

        foreach (HelpGuide::cases() as $guide) {
            expect($guides['guides'])->toHaveKey($guide->value);

            $entry = $guides['guides'][$guide->value];

            expect(array_keys($entry))->toBe(['title', 'summary', 'keywords']);

            foreach ($entry as $field => $value) {
                expect($value)->toBeString()->not->toBe('', "{$locale->value} help.guides.{$guide->value}.{$field} is empty");
            }

            expect($entry['summary'])->not->toBe($entry['title'])
                ->and(mb_strlen($entry['summary']))->toBeGreaterThan(40)
                ->and(count(array_filter(array_map('trim', preg_split('/[,،]/u', $entry['keywords']) ?: []))))->toBeGreaterThanOrEqual(5);
        }
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar'])
        ->and($keys['ar'])->toHaveCount(16);
});

it('writes the Arabic files in Arabic and points the partner guide to agreements', function (): void {
    foreach (helpContentFiles(Locale::Ar) as $label => $path) {
        expect((string) file_get_contents($path))->toMatch('/\p{Arabic}{3,}/u', "ar/{$label}.md is not Arabic");
    }

    expect(__('help.guides.partner.keywords', [], 'ar'))->toContain('اتفاقية')
        ->and(__('help.guides.recognition.title', [], 'ar'))->toContain('الشهادات');
});
