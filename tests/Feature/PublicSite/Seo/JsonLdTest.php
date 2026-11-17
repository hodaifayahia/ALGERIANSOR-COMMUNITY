<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Models\AppRelease;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\PublicPage;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Seo\JsonLd;
use App\Support\PublicSite\Seo\SeoBuilder;
use Carbon\CarbonImmutable;
use Database\Seeders\PublicSiteSeeder;

/*
 * schema.org JSON-LD (contract §5.3): no placeholder or null property, the university from the primary institution,
 * FAQPage only on each category's canonical page, MobileApplication only with a release, Event/NewsArticle shapes,
 * and JSON that is safe inside a script tag.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

/**
 * @return list<array<string, mixed>>
 */
function graphOf(PublicPageKey $key, Locale $locale = Locale::Ar): array
{
    app()->setLocale($locale->value);
    $json = app(SeoBuilder::class)->forPage(PublicPage::for($key)->load('sections'), [], $locale)->toArray()['json_ld'];

    expect($json)->toBeString();

    return json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR)['@graph'];
}

/**
 * @param  list<array<string, mixed>>  $graph
 * @return array<string, mixed>|null
 */
function nodeOfType(array $graph, string $type): ?array
{
    return collect($graph)->firstWhere('@type', $type);
}

it('describes the company without any placeholder or empty property', function (): void {
    $graph = graphOf(PublicPageKey::Home);
    $organization = nodeOfType($graph, 'Organization');

    expect($organization['name'])->toBe('ALGERIANSOR COMMUNITY')
        ->and($organization)->not->toHaveKey('alternateName')
        ->and($organization)->not->toHaveKey('foundingDate')
        ->and($organization)->not->toHaveKey('parentOrganization')
        ->and($organization['logo'])->toStartWith('http')
        ->and(json_encode($graph))->not->toContain('TO FILL');
});

it('adds the company facts once they are filled', function (): void {
    $settings = app(CompanyProfileSettings::class);
    $settings->company_name_ar = 'ألجيريانسور كوميونيتي';
    $settings->company_founding_year = 2019;
    $settings->save();

    $organization = nodeOfType(graphOf(PublicPageKey::About), 'Organization');

    expect($organization['alternateName'])->toBe('ألجيريانسور كوميونيتي')
        ->and($organization['foundingDate'])->toBe('2019');
});

it('omits the company node while its name is a placeholder', function (): void {
    $settings = app(CompanyProfileSettings::class);
    $settings->company_name = ['ar' => '[TO FILL: name]', 'fr' => '[TO FILL: name]', 'en' => '[TO FILL: name]'];
    $settings->save();

    expect(nodeOfType(graphOf(PublicPageKey::Home), 'Organization'))->toBeNull();
});

it('describes the University of Ghardaïa from the primary institution with its lead faculty', function (): void {
    $faculty = Faculty::factory()->create(['name' => ['ar' => 'كلية الاختبار', 'fr' => 'Faculté test', 'en' => 'Test faculty']]);
    $settings = app(CompanyProfileSettings::class);
    $settings->university_lead_faculty_id = $faculty->id;
    $settings->save();

    $university = nodeOfType(graphOf(PublicPageKey::Home, Locale::Fr), 'CollegeOrUniversity');

    expect($university['name'])->toBe(CompanyProfile::university('fr')['name'])
        ->and($university['department']['name'])->toBe('Faculté test')
        ->and($university)->not->toHaveKey('logo');
});

it('marks each FAQ question up on one canonical page only, and none on the contact page', function (): void {
    $pages = [];

    foreach (PublicPageKey::cases() as $key) {
        $faq = nodeOfType(graphOf($key), 'FAQPage');
        $pages[$key->value] = $faq === null ? [] : array_column($faq['mainEntity'], 'name');
    }

    $all = array_merge(...array_values($pages));

    expect($pages['contact'])->toBe([])
        ->and($pages['home'])->not->toBeEmpty()
        ->and($pages['app'])->not->toBeEmpty()
        ->and($all)->toBe(array_values(array_unique($all)));

    $published = FaqItem::query()->published()->count();
    expect(count($all))->toBe($published);
});

it('leaves unpublished questions out of the FAQ markup', function (): void {
    $item = FaqItem::query()->where('category', 'app')->firstOrFail();
    $item->update(['is_published' => false]);

    $names = array_column(nodeOfType(graphOf(PublicPageKey::App), 'FAQPage')['mainEntity'], 'name');

    expect($names)->not->toContain($item->getTranslation('question', 'ar'));
});

it('describes the Android app on /app only with a current release', function (): void {
    expect(nodeOfType(graphOf(PublicPageKey::App), 'MobileApplication'))->toBeNull();

    AppRelease::factory()->published()->withApk()->create(['version_name' => '1.4.0', 'size_bytes' => 12_400_000]);

    $app = nodeOfType(graphOf(PublicPageKey::App), 'MobileApplication');

    expect($app)->toMatchArray([
        'applicationCategory' => 'EducationalApplication',
        'softwareVersion' => '1.4.0',
        'downloadUrl' => route('app.download'),
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'DZD'],
    ])->and($app['operatingSystem'])->toStartWith('Android ')
        ->and(nodeOfType(graphOf(PublicPageKey::Home), 'MobileApplication'))->toBeNull();
});

it('types the page node and lists its section summaries', function (): void {
    $about = nodeOfType(graphOf(PublicPageKey::About, Locale::En), 'AboutPage');
    $breadcrumbs = nodeOfType(graphOf(PublicPageKey::About, Locale::En), 'BreadcrumbList');

    expect($about['url'])->toBe(url('/en/about'))
        ->and($about['inLanguage'])->toBe('en')
        ->and($about['hasPart'])->not->toBeEmpty()
        ->and(nodeOfType(graphOf(PublicPageKey::Contact), 'ContactPage'))->not->toBeNull()
        ->and(array_column($breadcrumbs['itemListElement'], 'item'))->toBe([url('/en'), url('/en/about')]);
});

it('escapes markup so the JSON can sit inside a script tag', function (): void {
    PublicPage::for(PublicPageKey::Impact)->setTranslation('meta_title', 'ar', '</script><script>alert(1)</script>')->save();

    app()->setLocale('ar');
    $json = (string) app(SeoBuilder::class)->forPage(PublicPage::for(PublicPageKey::Impact), [], Locale::Ar)->toArray()['json_ld'];

    expect($json)->not->toContain('<')
        ->and($json)->toContain(trim((string) json_encode('</script>', JSON_HEX_TAG | JSON_UNESCAPED_SLASHES), '"'))
        ->and(json_decode($json, true))->toBeArray();
});

it('builds Event and NewsArticle nodes for the later modules', function (): void {
    $jsonLd = app(JsonLd::class);

    $event = $jsonLd->event([
        'name' => 'Forum',
        'description' => '[TO FILL: description]',
        'url' => 'https://example.test/events/forum',
        'starts_at' => CarbonImmutable::parse('2026-12-01 09:00', 'Africa/Algiers'),
        'location' => 'Université de Ghardaïa',
    ]);
    $article = $jsonLd->newsArticle([
        'headline' => 'News',
        'published_at' => CarbonImmutable::parse('2026-11-20 10:00', 'Africa/Algiers'),
        'url' => 'javascript:alert(1)',
    ]);

    expect($event)->toMatchArray([
        '@type' => 'Event',
        'name' => 'Forum',
        'startDate' => '2026-12-01T09:00:00+01:00',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => ['@type' => 'Place', 'name' => 'Université de Ghardaïa'],
    ])->and($event)->not->toHaveKey('description')
        ->and($article)->toMatchArray(['@type' => 'NewsArticle', 'headline' => 'News', 'dateModified' => '2026-11-20T10:00:00+01:00'])
        ->and($article)->not->toHaveKey('url')
        ->and($jsonLd->event(['name' => 'No date']))->toBeNull()
        ->and($jsonLd->newsArticle(['published_at' => '2026-01-01']))->toBeNull();
});
