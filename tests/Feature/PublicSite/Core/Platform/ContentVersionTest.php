<?php

use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Settings\GeneralSettings;
use App\Support\PublicSite\ContentVersion;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Cache;

/*
 * ContentVersion (contract §2.4): add-then-increment on the database store, bumped by every public content change.
 */

it('stores a version on the database store at the first bump and never goes back after a flush', function (): void {
    config(['cache.default' => 'database']);
    Cache::flush();

    expect(Cache::has(ContentVersion::CACHE_KEY))->toBeFalse();

    ContentVersion::bump();
    $first = ContentVersion::current();

    ContentVersion::bump();
    expect(ContentVersion::current())->toBe($first + 1);

    Cache::flush();
    $this->travel(5)->seconds();

    expect(ContentVersion::current())->toBeGreaterThan($first);
});

it('bumps the version when public content changes', function (Closure $change): void {
    $this->seed(PublicSiteSeeder::class);
    $before = ContentVersion::current();

    $change();

    expect(ContentVersion::current())->toBeGreaterThan($before);
})->with([
    'a page' => [fn () => PublicPage::query()->firstOrFail()->update(['is_indexable' => false])],
    'a section' => [fn () => PageSection::query()->firstOrFail()->update(['is_visible' => false])],
    'a section deleted' => [fn () => PageSection::query()->where('type', 'final_cta')->firstOrFail()->delete()],
    'a site image' => [fn () => SiteImage::query()->firstOrFail()->update(['alt' => ['ar' => 'بديل']])],
    'an FAQ item' => [fn () => FaqItem::factory()->create()],
    'an organisation (Phase 2)' => [fn () => Organization::factory()->create()],
    'the primary institution (Phase 2)' => [fn () => Institution::primary()->update(['website' => 'https://www.univ-ghardaia.dz'])],
    'general settings' => [function (): void {
        $settings = app(GeneralSettings::class);
        $settings->contact_phone = '0550000000';
        $settings->save();
    }],
]);
