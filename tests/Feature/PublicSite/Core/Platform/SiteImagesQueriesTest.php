<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Models\SiteImage;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\SiteImages;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
 * SiteImages (contract §2.4, §9.4): the rows and their media are read once per request (a scoped memo, Octane-safe),
 * whatever the number of images a page shows, and a change made earlier in the same request is seen.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

/**
 * Number of queries on the site_images table and on the media of site images run by a callback.
 *
 * @return array{site_images: int, media: int}
 */
function siteImagesQueryCounts(Closure $callback): array
{
    $morphClass = (new SiteImage)->getMorphClass();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    $queries = collect(DB::getQueryLog());
    DB::disableQueryLog();

    return [
        'site_images' => $queries->filter(fn (array $query): bool => preg_match('/\bsite_images\b/', $query['query']) === 1)->count(),
        'media' => $queries->filter(fn (array $query): bool => preg_match('/\bmedia\b/', $query['query']) === 1
            && in_array($morphClass, $query['bindings'], true))->count(),
    ];
}

it('reads the site images of a page build with one site_images and one media query', function (): void {
    $builder = app(PublicPageBuilder::class);

    expect(siteImagesQueryCounts(fn () => $builder->build(PublicPageKey::Home, Locale::Ar, 'a', preview: true)))
        ->toBe(['site_images' => 1, 'media' => 1])
        ->and(siteImagesQueryCounts(function () use ($builder): void {
            $builder->build(PublicPageKey::Home, Locale::Fr, 'b', preview: true);
            $builder->build(PublicPageKey::App, Locale::En, 'a', preview: true);
        }))->toBe(['site_images' => 0, 'media' => 0]);
});

it('reloads the rows in the next request', function (): void {
    SiteImages::get('hero.poster');
    app()->forgetScopedInstances();

    expect(siteImagesQueryCounts(fn () => SiteImages::get('hero.poster')))->toBe(['site_images' => 1, 'media' => 1]);
});

it('sees an image changed, uploaded or reset earlier in the same request', function (): void {
    Storage::fake('public');
    Storage::fake('local');
    config(['asr.images.avif' => false]);
    app()->setLocale('fr');
    $default = asset('images/site/contact-map.svg');

    expect(SiteImages::get('contact.map')->src)->toBe($default);

    $row = SiteImage::forKey('contact.map');
    $row?->setTranslations('alt', ['ar' => 'خريطة الوصول', 'fr' => 'Plan d’accès'])->save();

    expect(SiteImages::get('contact.map')->alt)->toBe('Plan d’accès');

    $row?->addMedia(UploadedFile::fake()->image('map.jpg', 1200, 800))->toMediaCollection(SiteImage::IMAGE_COLLECTION);

    expect(SiteImages::get('contact.map')->src)->toEndWith('.webp');

    $row?->clearMediaCollection(SiteImage::IMAGE_COLLECTION);

    expect(SiteImages::get('contact.map')->src)->toBe($default);
});
