<?php

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Models\NewsPost;
use App\Models\PublicPage;
use App\Support\PublicSite\Modules;
use App\Support\PublicSite\Sections\Presenters\NewsSocialPresenter;
use App\Support\PublicSite\Sections\SectionContext;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\get;

/*
 * Public news pages (Phase 8 contract §8.3, ADR P8-F): published articles only, featured first, category filter,
 * pagination, the three locales with the Arabic fallback carrying its `lang`; article pages (404 for drafts, scheduled
 * and trashed articles) with SEO metadata and NewsArticle JSON-LD; the `news_social.news` slot of the home page, the
 * module navigation and the sitemap.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
});

it('lists only published articles, featured first then newest', function (): void {
    $newer = NewsPost::factory()->create(['slug' => 'newer-article', 'published_at' => now()->subHour()]);
    NewsPost::factory()->scheduled()->create(['slug' => 'scheduled-article']);
    NewsPost::factory()->create(['slug' => 'trashed-article'])->delete();

    get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('news/Index')
            ->has('articles', 2)
            ->where('articles.0.slug', 'launch-of-the-platform')
            ->where('articles.0.is_featured', true)
            ->where('articles.0.url', url('/news/launch-of-the-platform'))
            ->where('articles.1.slug', $newer->slug)
            ->where('pagination.total', 2)
            ->where('category', null)
            ->where('seo.og.type', 'website')
            ->where('seo.canonical', url('/news'))
            ->has('seo.alternates', 4));
});

it('filters by category and paginates', function (): void {
    config(['asr.news.per_page' => 1]);
    NewsPost::factory()->count(2)->create(['category' => NewsCategory::Press]);

    get(route('news.index', ['category' => 'press']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('articles', 1)
            ->where('articles.0.category', 'press')
            ->where('category', 'press')
            ->where('pagination.total', 2)
            ->where('pagination.last_page', 2)
            ->where('pagination.next_url', fn (?string $url): bool => str_contains((string) $url, 'category=press') && str_contains((string) $url, 'page=2')));

    get(route('news.index', ['category' => 'unknown']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('category', null)->where('pagination.total', 3));
});

it('shows every article in French and English with the Arabic fallback marked by its language', function (): void {
    NewsPost::factory()->create([
        'slug' => 'translated-article',
        'title' => ['ar' => 'خبر مترجم', 'fr' => 'Article traduit'],
        'published_at' => now()->subHour(),
    ]);

    get(route('fr.news.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('articles.0.slug', 'launch-of-the-platform')
            ->where('articles.0.title_lang', 'ar')
            ->where('articles.0.url', url('/fr/news/launch-of-the-platform'))
            ->where('articles.1.title', 'Article traduit')
            ->where('articles.1.title_lang', null)
            ->where('seo.canonical', url('/fr/news')));

    get(route('en.news.show', 'translated-article'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('article.title', 'خبر مترجم')
            ->where('article.title_lang', 'ar')
            ->where('article.body_lang', 'ar')
            ->where('seo.canonical', url('/en/news/translated-article')));
});

it('shows a published article with its SEO metadata and NewsArticle JSON-LD', function (): void {
    get(route('news.show', 'launch-of-the-platform'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('news/Show')
            ->where('article.slug', 'launch-of-the-platform')
            ->where('article.body', fn (string $body): bool => str_contains($body, '<p>'))
            ->where('indexUrl', url('/news'))
            ->where('seo.og.type', 'article')
            ->where('seo.canonical', url('/news/launch-of-the-platform'))
            ->where('seo.alternates', [
                ['hreflang' => 'ar', 'href' => url('/news/launch-of-the-platform')],
                ['hreflang' => 'fr', 'href' => url('/fr/news/launch-of-the-platform')],
                ['hreflang' => 'en', 'href' => url('/en/news/launch-of-the-platform')],
                ['hreflang' => 'x-default', 'href' => url('/news/launch-of-the-platform')],
            ])
            ->where('seo.json_ld', function (string $json): bool {
                $graph = json_decode($json, true)['@graph'];
                $article = collect($graph)->firstWhere('@type', 'NewsArticle');

                return $article !== null
                    && $article['url'] === url('/news/launch-of-the-platform')
                    && isset($article['datePublished'], $article['headline'], $article['publisher']);
            }));
});

it('answers 404 for drafts, scheduled, trashed and unknown articles', function (): void {
    $scheduled = NewsPost::factory()->scheduled()->create();
    $trashed = NewsPost::factory()->create();
    $trashed->delete();

    get(route('news.show', 'draft-article'))->assertNotFound();
    get(route('news.show', $scheduled->slug))->assertNotFound();
    get(route('news.show', $trashed->slug))->assertNotFound();
    get(route('news.show', 'no-such-article'))->assertNotFound();
});

it('lists up to three related published articles of the same category', function (): void {
    $category = $this->world->publishedPost->category;
    NewsPost::factory()->count(4)->create(['category' => $category]);
    NewsPost::factory()->draft()->create(['category' => $category]);
    NewsPost::factory()->create(['category' => NewsCategory::Press]);

    get(route('news.show', 'launch-of-the-platform'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('related', 3)
            ->where('related', fn ($related): bool => collect($related)->every(
                fn (array $item): bool => $item['category'] === $category->value && $item['slug'] !== 'launch-of-the-platform',
            )));
});

it('feeds the news_social section with live articles that replace the showcase', function (): void {
    $this->seed(PublicSiteSeeder::class);
    app()->detectEnvironment(fn (): string => 'demo');
    $section = PublicPage::for(PublicPageKey::Home)->sections()->where('type', SectionType::NewsSocial->value)->sole();

    $payload = app(NewsSocialPresenter::class)->present($section, new SectionContext(PublicPageKey::Home, Locale::Fr));

    expect($payload->source)->toBe(SectionSource::Live)
        ->and($payload->data['news'])->toHaveCount(1)
        ->and($payload->data['news'][0])->toMatchArray([
            'key' => $this->world->publishedPost->uuid,
            'url' => '/fr/news/launch-of-the-platform',
            'excerpt_lang' => 'ar',
        ]);

    OutreachWorld::moduleOff('news');

    $off = app(NewsSocialPresenter::class)->present($section, new SectionContext(PublicPageKey::Home, Locale::Fr));

    expect($off->source)->not->toBe(SectionSource::Live);
});

it('adds the news module to the public navigation only while the flag is on', function (): void {
    expect(Modules::available('news'))->toBeTrue();

    get(route('news.index'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site.module_nav', fn ($nav): bool => collect($nav)->contains('key', 'news')));

    OutreachWorld::moduleOff('news');

    expect(Modules::available('news'))->toBeFalse();
    get(route('news.index'))->assertNotFound();
});

it('lists the news index and the published articles in the sitemap', function (): void {
    $xml = get(route('sitemap'))->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.url('/news').'</loc>')
        ->toContain('<loc>'.url('/fr/news/launch-of-the-platform').'</loc>')
        ->toContain('hreflang="en" href="'.url('/en/news/launch-of-the-platform').'"')
        ->not->toContain('draft-article');
});
