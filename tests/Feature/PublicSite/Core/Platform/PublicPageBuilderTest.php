<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Sections\SectionRegistry;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Cache;

/*
 * PublicPageBuilder (contract §3.4, §3.5, §4.5): section arrays, caching per version/page/locale/variant, preview.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

function publicPageBuilder(): PublicPageBuilder
{
    return app(PublicPageBuilder::class);
}

it('builds the visible sections of a page in order with the shape of the contract', function (): void {
    $build = publicPageBuilder()->build(PublicPageKey::Home, Locale::Ar, 'a');
    $first = $build['sections'][0];

    expect($build['pageKey'])->toBe('home')
        ->and($first['type'])->toBe('hero')
        ->and($first)->toHaveKeys(['id', 'type', 'anchor', 'eyebrow', 'heading', 'intro', 'source', 'empty_behaviour', 'data'])
        ->and(collect($build['sections'])->pluck('type'))->not->toContain('team', 'values_block')
        ->and($build['seo'])->toHaveKeys(['title', 'description', 'canonical', 'robots', 'alternates', 'og', 'twitter', 'json_ld'])
        ->and($build['seo']['canonical'])->toBe(url('/'));
});

it('caches builds per content version, page, locale and variant', function (): void {
    publicPageBuilder()->build(PublicPageKey::About, Locale::Fr, 'a');

    expect(Cache::has(PublicPageBuilder::cacheKey(PublicPageKey::About, Locale::Fr, 'a')))->toBeTrue()
        ->and(Cache::has(PublicPageBuilder::cacheKey(PublicPageKey::About, Locale::En, 'a')))->toBeFalse();

    $section = PublicPage::for(PublicPageKey::About)->sections()->where('type', 'page_hero')->firstOrFail();
    $section->setTranslation('heading', 'fr', 'Titre modifié')->save();

    expect(publicPageBuilder()->build(PublicPageKey::About, Locale::Fr, 'a')['sections'][0]['heading'])->toBe('Titre modifié');
});

it('serves a cached build without querying sections again', function (): void {
    publicPageBuilder()->build(PublicPageKey::Contact, Locale::Ar, 'a');

    PageSection::query()->update(['heading' => json_encode(['ar' => 'تغيير مباشر في القاعدة'])]);

    expect(collect(publicPageBuilder()->build(PublicPageKey::Contact, Locale::Ar, 'a')['sections'])->pluck('heading'))
        ->not->toContain('تغيير مباشر في القاعدة');

    ContentVersion::bump();

    expect(collect(publicPageBuilder()->build(PublicPageKey::Contact, Locale::Ar, 'a')['sections'])->pluck('heading'))
        ->toContain('تغيير مباشر في القاعدة');
});

it('renders hidden sections flagged with an admin hint in the uncached preview only', function (): void {
    $build = publicPageBuilder()->build(PublicPageKey::Home, Locale::En, 'b', preview: true);
    $team = collect($build['sections'])->firstWhere('type', 'team');

    expect($team)->not->toBeNull()
        ->and($team['hidden'])->toBeTrue()
        ->and($team['admin_hint'])->toBe(__('website.hints.team', [], 'en'))
        ->and(Cache::has(PublicPageBuilder::cacheKey(PublicPageKey::Home, Locale::En, 'b')))->toBeFalse();
});

it('drops empty sections that hide themselves and keeps those with an empty state, unless previewed', function (): void {
    $empty = new class implements SectionPresenter
    {
        public function present(PageSection $section, SectionContext $context): ?SectionPayload
        {
            return SectionPayload::empty();
        }
    };

    $registry = Mockery::mock(SectionRegistry::class);
    $registry->shouldReceive('presenterFor')->andReturn($empty);
    $registry->shouldReceive('adminUrl')->andReturn(null);
    app()->instance(SectionRegistry::class, $registry);

    $page = PublicPage::for(PublicPageKey::Impact);
    $page->sections()->where('type', 'rich_text')->update(['empty_behaviour' => SectionEmptyBehaviour::Hide->value]);
    $page->sections()->where('type', 'live_impact')->update(['empty_behaviour' => SectionEmptyBehaviour::EmptyState->value]);

    $types = collect(publicPageBuilder()->build(PublicPageKey::Impact, Locale::Ar, 'a')['sections'])->pluck('type');
    $preview = collect(publicPageBuilder()->build(PublicPageKey::Impact, Locale::Ar, 'a', preview: true)['sections']);

    expect($types)->not->toContain('rich_text')
        ->and($types)->toContain('live_impact')
        ->and($preview->pluck('type'))->toContain('rich_text')
        ->and($preview->firstWhere('type', 'rich_text')['admin_hint'])->toBe(__('website.hints.rich_text', [], 'ar'));
});

it('serves the same build from a cache that unserializes without classes, as the database and Redis stores do', function (): void {
    config(['cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::forgetDriver('array');

    foreach (PublicPageKey::cases() as $key) {
        $fresh = publicPageBuilder()->build($key, Locale::Ar, 'a');
        $cached = publicPageBuilder()->build($key, Locale::Ar, 'a');

        expect(Cache::has(PublicPageBuilder::cacheKey($key, Locale::Ar, 'a')))->toBeTrue()
            ->and(json_encode($cached))->toBe(json_encode($fresh))
            ->and(json_encode($cached))->not->toContain('__PHP_Incomplete_Class');
    }
});

it('sends the data of an empty section as an object, also when it comes from a serializing cache', function (): void {
    config(['cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::forgetDriver('array');

    $empty = new class implements SectionPresenter
    {
        public function present(PageSection $section, SectionContext $context): ?SectionPayload
        {
            return SectionPayload::empty();
        }
    };

    $registry = Mockery::mock(SectionRegistry::class);
    $registry->shouldReceive('presenterFor')->andReturn($empty);
    $registry->shouldReceive('adminUrl')->andReturn(null);
    app()->instance(SectionRegistry::class, $registry);

    PublicPage::for(PublicPageKey::Impact)->sections()->update(['empty_behaviour' => SectionEmptyBehaviour::EmptyState->value]);

    publicPageBuilder()->build(PublicPageKey::Impact, Locale::Fr, 'a');
    $sections = publicPageBuilder()->build(PublicPageKey::Impact, Locale::Fr, 'a')['sections'];
    $preview = publicPageBuilder()->build(PublicPageKey::Impact, Locale::Fr, 'a', preview: true)['sections'];

    expect($sections)->not->toBe([])
        ->and(collect($sections)->every(fn (array $section): bool => $section['data'] instanceof stdClass))->toBeTrue()
        ->and(collect($preview)->every(fn (array $section): bool => $section['data'] instanceof stdClass))->toBeTrue()
        ->and(json_encode($sections[0]['data']))->toBe('{}');
});

it('marks headings that fell back to another locale with their language', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);

    $section = PublicPage::for(PublicPageKey::About)->sections()->where('type', 'page_hero')->firstOrFail();
    $section->forceFill(['heading' => ['ar' => 'عنوان عربي', 'fr' => '[TO FILL: titre]', 'en' => null]])->save();

    $built = publicPageBuilder()->build(PublicPageKey::About, Locale::Fr, 'a')['sections'][0];

    expect($built['heading'])->toBe('عنوان عربي')
        ->and($built['heading_lang'])->toBe('ar');
});

it('renders an empty page instead of failing when the page row is missing', function (): void {
    PublicPage::query()->where('key', 'contact')->delete();

    $build = publicPageBuilder()->build(PublicPageKey::Contact, Locale::Ar, 'a');

    expect($build['sections'])->toBe([])
        ->and($build['seo']['canonical'])->toBe(url('/contact'));
});

it('uses the fallback presenter for types without one', function (): void {
    $section = PageSection::query()->where('type', SectionType::FinalCta->value)->firstOrFail();

    $built = collect(publicPageBuilder()->build($section->page->key, Locale::Ar, 'a')['sections'])->firstWhere('type', 'final_cta');

    expect($built['source'])->toBeIn(['static', 'live', 'showcase', 'empty']);
});
