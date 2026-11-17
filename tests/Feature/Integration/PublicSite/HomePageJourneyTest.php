<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage;
use App\Filament\Admin\Resources\PublicPages\RelationManagers\SectionsRelationManager;
use App\Filament\Admin\Resources\SiteImages\Pages\EditSiteImage;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Support\PublicSite\ContentVersion;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Integration\PublicSite\Support\PublicSiteJourney;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * Phase 3 journeys of the homepage across the tracks (contract §13.1 Integrator): the seeded homepage in demo and
 * production modes (Core seeder, T2–T5 presenters, T4 content check), the section builder's reorder and hide (T4)
 * and a site image swap (T3) reflected on `/` through the cache version (Core).
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    PublicSiteJourney::seedSite();
});

it('renders the sixteen homepage sections in demo mode, the later modules badged as showcase', function (): void {
    PublicSiteJourney::showcaseMode();

    // The values block is seeded hidden (contract §3.3); an administrator switches it on.
    PageSection::query()->where('type', SectionType::ValuesBlock->value)->update(['is_visible' => true]);
    ContentVersion::bump();

    $response = $this->get('/')->assertOk();
    $expected = array_values(array_filter(
        array_map(fn (SectionType $type): string => $type->value, PublicPageKey::Home->defaultSections()),
        // No team member is published by the seeder (five unpublished placeholders), so the team section hides.
        fn (string $type): bool => $type !== SectionType::Team->value,
    ));

    expect(PublicSiteJourney::types($response))->toBe($expected)
        ->and($expected)->toHaveCount(16);

    foreach (['featured_now', 'testimonials', 'partners', 'media_mentions'] as $type) {
        expect(PublicSiteJourney::section($response, $type)['source'] ?? null)->toBe('showcase', "{$type} is not badged as showcase");
    }

    // The hero carries the page's only h1 and is never showcase content.
    expect(PublicSiteJourney::types($response)[0])->toBe('hero')
        ->and(PublicSiteJourney::section($response, 'hero')['source'])->not->toBe('showcase');
});

it('publishes no placeholder on any public page in production mode, while the content check fails', function (): void {
    PublicSiteJourney::productionMode();

    foreach (PublicSiteJourney::PUBLIC_PATHS as $path) {
        foreach (['', '/fr', '/en'] as $prefix) {
            $url = $prefix === '' ? $path : rtrim($prefix.$path, '/');
            // A fresh visitor each time: a visit to /fr or /en is an explicit choice that redirects / (ADR P3-A).
            $this->flushSession();
            $html = (string) $this->get($url)->assertOk()->getContent();

            expect($html)->not->toContain('[TO FILL', "{$url} publishes a placeholder");
        }
    }

    // The seeded company profile still holds placeholders: the gate check refuses to pass (report mode passes here).
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);
    $this->artisan('asr:content-check')->assertExitCode(0);
});

it('reflects a reorder and a hidden section of the section builder on the homepage', function (): void {
    asAdmin();
    $home = PublicPage::query()->where('key', PublicPageKey::Home->value)->firstOrFail();
    $before = PublicSiteJourney::types($this->get('/')->assertOk());

    $ids = PageSection::query()->where('public_page_id', $home->id)->orderBy('sort_order')->pluck('id', 'type');
    $order = $ids->except(['hero', 'faq'])->prepend($ids['faq'], 'faq')->prepend($ids['hero'], 'hero')
        ->map(fn (int $id): string => (string) $id)->values()->all();

    $manager = Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $home, 'pageClass' => EditPublicPage::class]);
    $manager->call('reorderTable', $order)
        ->call('updateTableColumnState', 'is_visible', (string) $ids['final_cta'], false);

    $after = PublicSiteJourney::types($this->get('/')->assertOk());

    expect(array_slice($after, 0, 2))->toBe(['hero', 'faq'])
        ->and($after)->not->toContain('final_cta')
        ->and(count($after))->toBe(count($before) - 1);

    // The hidden section is still shown, marked hidden, in the admin preview.
    $preview = PublicSiteJourney::types($this->get(PreviewPublicPage::signedUrl($home, Locale::Ar))->assertOk());
    expect($preview)->toContain('final_cta');
});

it('shows a swapped site image on the homepage', function (): void {
    PagesFixtures::fakeDisks();
    asAdmin();

    $default = PublicSiteJourney::section($this->get('/')->assertOk(), 'hero')['data']['poster']['src'] ?? null;
    expect($default)->toEndWith('.svg');

    Livewire::test(EditSiteImage::class, ['record' => SiteImage::forKey('hero.poster')->getRouteKey()])
        ->fillForm([
            'image' => UploadedFile::fake()->image('poster.jpg', 1600, 900),
            'alt' => ['ar' => 'واحة عند الغروب', 'fr' => null, 'en' => null],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $poster = PublicSiteJourney::section($this->get('/')->assertOk(), 'hero')['data']['poster'] ?? [];

    expect($poster['src'] ?? null)->toEndWith('.webp')
        ->and($poster['src'])->not->toBe($default)
        ->and($poster['src'])->not->toContain('poster.jpg');
});
