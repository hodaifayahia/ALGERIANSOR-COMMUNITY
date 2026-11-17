<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * feature_tour and pillars (contract §3.2): module flags ("coming soon" while Modules::available() is false), tab
 * selection per page, localized and safe links.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('presents every tab on the home page as coming soon while no module is available', function (): void {
    config([
        'asr.public_site.module_routes.events' => null,
        'asr.public_site.module_routes.projects' => null,
        'asr.public_site.module_routes.incubator' => null,
        'asr.public_site.module_routes.talents' => null,
        'asr.public_site.module_routes.news' => null,
    ]);

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::FeatureTour), Locale::Fr);
    $tabs = collect($payload->data['tabs']);

    expect($payload->source->value)->toBe('static')
        ->and($payload->data['tablist_label'])->not->toBeNull()
        ->and($tabs)->toHaveCount(9)
        ->and($tabs->first())->toHaveKeys(['key', 'icon', 'label', 'title', 'bullets', 'href', 'available', 'web_image', 'app_image'])
        ->and($tabs->pluck('available')->unique()->all())->toBe([false])
        ->and($tabs->pluck('href')->unique()->all())->toBe(['/fr/about#pillars'])
        ->and($tabs->first()['bullets'])->toHaveCount(3)
        ->and($tabs->first()['web_image']['src'])->toEndWith('/images/site/feature-community-web.svg');
});

it('limits and orders the tabs with the page option', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::FeatureTour, PublicPageKey::ForTeachers));

    expect(collect($payload->data['tabs'])->pluck('key')->all())
        ->toBe(['community', 'events', 'initiatives_hours', 'projects_srfp', 'academy', 'messages']);
});

it('links an available module to its page', function (): void {
    Route::get('/events-test', fn () => 'ok')->name('events.index.test');
    Route::getRoutes()->refreshNameLookups();
    config(['asr.public_site.module_routes.events' => 'events.index.test']);

    $tabs = collect(NarrativeSections::present(NarrativeSections::section(SectionType::FeatureTour))->data['tabs'])->keyBy('key');

    expect($tabs['events']['available'])->toBeTrue()
        ->and($tabs['events']['href'])->toBe('/events')
        ->and($tabs['community']['available'])->toBeFalse();
});

it('turns a stored javascript href into null', function (): void {
    Route::get('/events-test', fn () => 'ok')->name('events.index.test');
    Route::getRoutes()->refreshNameLookups();
    config(['asr.public_site.module_routes.events' => 'events.index.test']);

    $section = NarrativeSections::section(SectionType::FeatureTour);
    $tabs = $section->content['tabs'];
    $tabs[1]['href'] = 'javascript:alert(1)';
    NarrativeSections::setContent($section, ['tabs' => $tabs]);

    $events = collect(NarrativeSections::present($section)->data['tabs'])->firstWhere('key', 'events');

    expect($events['href'])->toBeNull();
});

it('presents the pillars with coming soon flags and links only for available pillars', function (): void {
    $section = NarrativeSections::section(SectionType::Pillars, PublicPageKey::About);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $en = collect(NarrativeSections::present($section, Locale::En)->data['items'])->keyBy('key');

    expect($ar->source->value)->toBe('static')
        ->and($ar->data['items'])->toHaveCount(10)
        ->and($ar->data['items'][0])->toHaveKeys(['key', 'code', 'icon', 'name', 'value', 'href', 'available'])
        ->and($en['members']['available'])->toBeTrue()
        ->and($en['members']['href'])->toBe('/en/impact')
        ->and($en['agreements']['available'])->toBeFalse()
        ->and($en['agreements']['href'])->toBeNull()
        ->and($en['asr']['code'])->toBe('ASR');
});

it('marks a pillar description filled only in Arabic with its language', function (): void {
    $section = NarrativeSections::section(SectionType::Pillars, PublicPageKey::About);
    $items = $section->content['items'];
    $items[0]['value'] = ['ar' => 'وصف عربي فقط', 'fr' => null, 'en' => ''];
    NarrativeSections::setContent($section, ['items' => $items]);

    $first = NarrativeSections::present($section, Locale::Fr)->data['items'][0];

    expect($first['value'])->toBe('وصف عربي فقط')
        ->and($first['value_lang'])->toBe('ar');
});
