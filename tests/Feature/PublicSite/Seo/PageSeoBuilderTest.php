<?php

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Models\PublicPage;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use App\Support\PublicSite\Seo\SeoBuilder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/*
 * Head metadata of the public pages (contract §5.1): current-locale meta only, fallbacks, canonical and alternates,
 * robots by environment and page switch, and the Open Graph image chain.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->landing = json_decode((string) file_get_contents(database_path('data/landing/landing-copy.json')), true);
});

/**
 * @return array<string, mixed>
 */
function seoFor(PublicPageKey $key, Locale $locale): array
{
    app()->setLocale($locale->value);
    $page = PublicPage::for($key)->load('sections');

    return app(SeoBuilder::class)->forPage($page, [], $locale)->toArray();
}

it('uses the page meta of the current locale', function (Locale $locale): void {
    $seo = seoFor(PublicPageKey::About, $locale);

    expect($seo['title'])->toBe($this->landing['seo']['about']['title'][$locale->value])
        ->and($seo['description'])->toBe($this->landing['seo']['about']['description'][$locale->value])
        ->and($seo['og']['title'])->toBe($seo['title'])
        ->and($seo['og']['locale'])->toBe(['ar' => 'ar_DZ', 'fr' => 'fr_DZ', 'en' => 'en_US'][$locale->value]);
})->with([Locale::Ar, Locale::Fr, Locale::En]);

it('builds the canonical URL and the hreflang alternates with x-default in Arabic', function (): void {
    $seo = seoFor(PublicPageKey::ForStudents, Locale::Fr);

    expect($seo['canonical'])->toBe(url('/fr/for-students'))
        ->and($seo['og']['url'])->toBe($seo['canonical'])
        ->and(collect($seo['alternates'])->pluck('href', 'hreflang')->all())->toBe([
            'ar' => url('/for-students'),
            'fr' => url('/fr/for-students'),
            'en' => url('/en/for-students'),
            'x-default' => url('/for-students'),
        ]);
});

it('falls back to the French default description, never to the Arabic meta, on a French page without French meta', function (): void {
    $page = PublicPage::for(PublicPageKey::About);
    $page->setTranslation('meta_title', 'fr', '')->setTranslation('meta_description', 'fr', '')->save();

    foreach ($page->sections as $section) {
        $section->setTranslation('seo_summary', 'fr', '')->save();
    }

    $default = PublicSiteSettings::valueOrDefault('default_meta_description');
    $seo = seoFor(PublicPageKey::About, Locale::Fr);

    expect($seo['description'])->toBe($default['fr'])
        ->and($seo['description'])->not->toBe($this->landing['seo']['about']['description']['ar'])
        ->and($seo['title'])->toBe(__('seo.pages.about', [], 'fr'));
});

it('uses the first visible section summary before the default description', function (): void {
    $page = PublicPage::for(PublicPageKey::Impact);
    $page->setTranslation('meta_description', 'en', '[TO FILL: impact description]')->save();
    $page->sections()->first()->setTranslation('seo_summary', 'en', 'Live numbers of the programme.')->save();

    expect(seoFor(PublicPageKey::Impact, Locale::En)['description'])->toBe('Live numbers of the programme.');
});

it('is noindex outside indexable environments and when the page switch is off', function (): void {
    expect(seoFor(PublicPageKey::Home, Locale::Ar)['robots'])->toBe('noindex,nofollow');

    config(['asr.public_site.indexable' => true]);

    expect(seoFor(PublicPageKey::Home, Locale::Ar)['robots'])->toBe('index,follow');

    PublicPage::for(PublicPageKey::Contact)->update(['is_indexable' => false]);

    expect(seoFor(PublicPageKey::Contact, Locale::Ar)['robots'])->toBe('noindex,nofollow');

    $settings = app(PublicSiteSettings::class);
    $settings->indexable = false;
    $settings->save();

    expect(seoFor(PublicPageKey::Home, Locale::Ar)['robots'])->toBe('noindex,nofollow');
});

it('points the Open Graph image at the generated file once it exists, else at the default image', function (): void {
    Storage::fake('public');
    $renderer = app(OgImageRenderer::class);
    $builder = app(PageSeoBuilder::class);

    $seo = seoFor(PublicPageKey::Home, Locale::Ar);

    if (! $renderer->canRender()) {
        expect($seo['og']['image']['url'])->toBe(asset(OgImageRenderer::FALLBACK_ASSET));
    } else {
        expect($seo['og']['image']['url'])->toBe(route('og.image', ['locale' => 'ar', 'page' => 'home']));
    }

    $path = $renderer->relativePath('home', Locale::Ar, $seo['title'], $builder->siteName(Locale::Ar));
    Storage::disk('public')->put($path, 'png');

    $seo = seoFor(PublicPageKey::Home, Locale::Ar);

    expect($seo['og']['image'])->toMatchArray([
        'url' => Storage::disk('public')->url($path),
        'width' => 1200,
        'height' => 630,
    ])->and($seo['og']['image']['alt'])->toContain($seo['title'])
        ->and($seo['twitter']['card'])->toBe('summary_large_image');
});

it('describes legal and utility pages', function (): void {
    $legal = app(SeoBuilder::class)->forLegal(LegalPageKey::Cookies, Locale::En)->toArray();
    $utility = app(SeoBuilder::class)->forUtility('Fact sheet', 'media-kit.fact-sheet', Locale::Fr)->toArray();

    expect($legal['title'])->toBe(__('seo.legal.cookies.title', [], 'en'))
        ->and($legal['description'])->toBe(__('seo.legal.cookies.description', [], 'en'))
        ->and($legal['canonical'])->toBe(url('/en/cookies'))
        ->and($legal['json_ld'])->toContain('"BreadcrumbList"')
        ->and($utility['robots'])->toBe('noindex,nofollow')
        ->and($utility['canonical'])->toBe(url('/fr/media-kit/fact-sheet'))
        ->and($utility['json_ld'])->toBeNull();
});

it('renders the SEO props of the home page with JSON-LD', function (): void {
    $this->get('/en')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/Page', false)
            ->where('seo.title', $this->landing['seo']['home']['title']['en'])
            ->where('seo.canonical', url('/en'))
            ->where('seo.json_ld', fn (?string $json): bool => $json !== null && json_decode($json, true)['@context'] === 'https://schema.org'));
});
