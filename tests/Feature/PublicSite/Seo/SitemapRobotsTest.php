<?php

use App\Enums\HelpGuide;
use App\Enums\PublicPageKey;
use App\Models\PublicPage;
use App\Settings\PublicSiteSettings;
use Database\Seeders\PublicSiteSeeder;

/*
 * sitemap.xml and robots.txt (contract §5.5): every indexable URL in three locales with hreflang alternates, and robots
 * rules checked by a prefix/`$` matcher so that every sitemap URL stays crawlable while panels, auth pages and the
 * tracking endpoint do not.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

/**
 * @return list<string> the `<loc>` of every sitemap entry
 */
function sitemapLocations(): array
{
    $response = test()->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $xml = simplexml_load_string((string) $response->getContent());

    expect($xml)->not->toBeFalse();

    $locations = [];

    foreach ($xml->url as $url) {
        $locations[] = (string) $url->loc;
    }

    return $locations;
}

/**
 * Whether robots rules allow a path (longest matching rule wins, Allow wins a tie; `$` anchors the end), the way
 * Google and RFC 9309 read them.
 */
function robotsAllows(string $robots, string $path): bool
{
    $best = ['length' => -1, 'allow' => true];

    foreach (preg_split('/\R/', $robots) ?: [] as $line) {
        if (! preg_match('/^(Allow|Disallow):\s*(\S*)\s*$/i', trim($line), $match) || $match[2] === '') {
            continue;
        }

        $rule = $match[2];
        $anchored = str_ends_with($rule, '$');
        $prefix = $anchored ? substr($rule, 0, -1) : $rule;
        $matches = $anchored ? $path === $prefix : str_starts_with($path, $prefix);

        if (! $matches) {
            continue;
        }

        $allow = strtolower($match[1]) === 'allow';
        $length = strlen($rule);

        if ($length > $best['length'] || ($length === $best['length'] && $allow)) {
            $best = ['length' => $length, 'allow' => $allow];
        }
    }

    return $best['allow'];
}

it('lists every public and legal page in the three locales with hreflang alternates', function (): void {
    $response = $this->get('/sitemap.xml');
    $xml = simplexml_load_string((string) $response->getContent());
    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $xml->registerXPathNamespace('xhtml', 'http://www.w3.org/1999/xhtml');

    $locations = sitemapLocations();

    // + 3 legal pages, + 1 news index (Phase 8), + the help index and one page per guide (Phase 11).
    expect($locations)->toHaveCount((count(PublicPageKey::cases()) + 3 + 1 + 1 + count(HelpGuide::cases())) * 3)
        ->and($locations)->toContain(url('/'), url('/fr'), url('/en/about'), url('/fr/privacy'), url('/en/cookies'))
        ->and($locations)->not->toContain(url('/media-kit/fact-sheet'))
        ->and($locations)->toBe(array_values(array_unique($locations)));

    $first = $xml->xpath('//s:url')[0];
    $alternates = [];

    foreach ($first->children('http://www.w3.org/1999/xhtml')->link as $link) {
        $alternates[(string) $link->attributes()['hreflang']] = (string) $link->attributes()['href'];
    }

    expect($alternates)->toBe(['ar' => url('/'), 'fr' => url('/fr'), 'en' => url('/en'), 'x-default' => url('/')])
        ->and((string) $first->priority)->toBe('1.0')
        ->and((string) $first->changefreq)->toBe('daily')
        ->and((string) $first->lastmod)->not->toBe('');
});

it('leaves pages switched to noindex out of the sitemap', function (): void {
    PublicPage::for(PublicPageKey::MediaKit)->update(['is_indexable' => false]);

    $locations = sitemapLocations();

    expect($locations)->not->toContain(url('/media-kit'), url('/fr/media-kit'))
        ->and($locations)->toHaveCount((count(PublicPageKey::cases()) - 1 + 3 + 1 + 1 + count(HelpGuide::cases())) * 3);
});

it('disallows everything outside indexable mode', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nDisallow: /\n");
});

it('disallows everything when an administrator switches indexing off', function (): void {
    config(['asr.public_site.indexable' => true]);
    $settings = app(PublicSiteSettings::class);
    $settings->indexable = false;
    $settings->save();

    expect((string) $this->get('/robots.txt')->getContent())->toBe("User-agent: *\nDisallow: /\n");
});

it('allows every sitemap URL and blocks the panels, auth pages and tracking in indexable mode', function (): void {
    config(['asr.public_site.indexable' => true]);

    $robots = (string) $this->get('/robots.txt')->assertOk()->getContent();

    expect($robots)->toContain("User-agent: *\nAllow: /\n")
        ->and($robots)->toContain('Sitemap: '.route('sitemap'));

    foreach (sitemapLocations() as $location) {
        $path = (string) (parse_url($location, PHP_URL_PATH) ?? '/');

        expect(robotsAllows($robots, $path === '' ? '/' : $path))->toBeTrue("{$path} should be crawlable");
    }

    foreach (['/terms', '/fr/terms', '/partners/apply', '/partners', '/app', '/app/download', '/og/ar/home.png', '/sitemap.xml'] as $allowed) {
        expect(robotsAllows($robots, $allowed))->toBeTrue("{$allowed} should be crawlable");
    }

    foreach (['/admin', '/admin/x', '/teacher', '/student/profile', '/partner', '/partner/dashboard', '/_t', '/login', '/register',
        '/forgot-password', '/reset-password/abc', '/two-factor-challenge', '/email/verify', '/user/profile-information',
        '/account/pending', '/dashboard', '/newsletter/confirm/x', '/locale/fr', '/livewire/update', '/preview/home'] as $blocked) {
        expect(robotsAllows($robots, $blocked))->toBeFalse("{$blocked} should be disallowed");
    }
});
