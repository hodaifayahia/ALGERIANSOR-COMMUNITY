<?php

use App\Enums\Locale;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Support\PublicSite\Sections\Presenters\HeroPresenter;
use App\Support\PublicSite\Sections\SectionRegistry;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * Hero (contract §3.2 `hero`, §7.4): variants from SectionContext, calls to action, app status, counters, trust line,
 * poster sources.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->landing = json_decode((string) file_get_contents(database_path('data/landing/landing-copy.json')), true);
});

it('is resolved by convention', function (): void {
    expect(app(SectionRegistry::class)->presenterFor(SectionType::Hero))
        ->toBeInstanceOf(HeroPresenter::class);
});

it('presents variant a in Arabic and French with the shape of the component', function (): void {
    $section = NarrativeSections::section(SectionType::Hero);

    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('static')
        ->and($ar->data)->toHaveKeys([
            'variant', 'headline', 'explanation', 'promise', 'primary_cta', 'primary_cta_signed_in', 'primary_href',
            'secondary_cta', 'secondary_href', 'app_status', 'video_label', 'poster', 'video', 'images', 'screens',
            'counters', 'counters_source', 'university', 'company_name',
        ])
        ->and($ar->data['variant'])->toBe('a')
        ->and($ar->data['headline'])->toBe($this->landing['hero']['headline']['ar'])
        ->and($fr->data['headline'])->toBe($this->landing['hero']['headline']['fr'])
        ->and($ar->data['primary_href'])->toBe('/register')
        ->and($ar->data['secondary_href'])->toBe('/app')
        ->and($fr->data['secondary_href'])->toBe('/fr/app')
        ->and($ar->data['university']['name'])->toBe('جامعة غرداية')
        ->and($ar->data['university']['logo'])->toBeNull()
        ->and($ar->data['screens'])->toHaveCount(3)
        ->and($ar->data['screens'][0]['key'])->toBe('feed')
        ->and($ar->data['poster']['src'])->toEndWith('/images/site/hero-poster.svg');
});

it('chooses the headline of variant b from the context and falls back to variant a for its other fields', function (): void {
    $section = NarrativeSections::section(SectionType::Hero);
    NarrativeSections::setContent($section, ['variants.b.explanation' => null]);

    $payload = NarrativeSections::present($section, Locale::En, 'b');

    expect($payload->data['variant'])->toBe('b')
        ->and($payload->data['headline'])->toBe($this->landing['hero']['headline_variant_b']['en'])
        ->and($payload->data['explanation'])->toBe($this->landing['hero']['explanation']['en']);
});

it('says the app is coming soon until a release with an APK is published', function (): void {
    Storage::fake('local');
    $section = NarrativeSections::section(SectionType::Hero);

    expect(NarrativeSections::present($section)->data)
        ->toMatchArray(['app_status' => 'prerelease', 'secondary_cta' => $this->landing['hero']['secondary_cta_prerelease']['ar']]);

    AppRelease::factory()->published()->withApk()->create();

    expect(NarrativeSections::present($section)->data)
        ->toMatchArray(['app_status' => 'available', 'secondary_cta' => $this->landing['hero']['secondary_cta']['ar']]);
});

it('shows only public counters and flags demo numbers', function (): void {
    $section = NarrativeSections::section(SectionType::Hero);

    NarrativeSections::fakeStats([
        'members' => ['value' => 120, 'source' => StatsSnapshot::LIVE],
        'verified_hours' => ['value' => 0, 'source' => StatsSnapshot::LIVE],
        'partners' => ['value' => null, 'source' => StatsSnapshot::UNAVAILABLE],
    ]);

    $payload = NarrativeSections::present($section, Locale::Fr);

    expect($payload->data['counters'])->toBe([['key' => 'members', 'value' => 120, 'label' => __('enums.public_metric.members', [], 'fr')]])
        ->and($payload->data['counters_source'])->toBe('live');

    NarrativeSections::fakeStats([
        'members' => ['value' => 120, 'source' => StatsSnapshot::LIVE],
        'initiatives_completed' => ['value' => 5, 'source' => StatsSnapshot::SHOWCASE],
    ]);

    expect(NarrativeSections::present($section)->data['counters_source'])->toBe('showcase');

    NarrativeSections::setOptions($section, ['show_counters' => false]);

    expect(NarrativeSections::present($section)->data['counters'])->toBe([]);
});

it('returns nothing when no headline survives the placeholder rule in production', function (): void {
    $section = NarrativeSections::section(SectionType::Hero);
    NarrativeSections::setContent($section, [
        'variants.a.headline' => ['ar' => '[TO FILL: headline]'],
        'variants.b.headline' => null,
    ]);

    expect(NarrativeSections::present($section))->not->toBeNull();

    NarrativeSections::stripPlaceholders();

    expect(NarrativeSections::present($section))->toBeNull()
        ->and(NarrativeSections::present($section, preview: true)->data['headline'])->toBe(__('website.preview.to_fill'));
});

it('falls back to Arabic text on the French page', function (): void {
    $section = NarrativeSections::section(SectionType::Hero);
    NarrativeSections::setContent($section, ['promise' => ['ar' => 'وعد بالعربية فقط', 'fr' => '', 'en' => null]]);

    expect(NarrativeSections::present($section, Locale::Fr)->data['promise'])->toBe('وعد بالعربية فقط');
});

it('serves an uploaded cover image through its public conversions, with AVIF sources only when enabled', function (bool $avif): void {
    Storage::fake('local');
    Storage::fake('public');
    config(['asr.images.avif' => $avif]);

    $section = NarrativeSections::section(SectionType::Hero);
    $section->addMedia(UploadedFile::fake()->image('poster.jpg', 1600, 900))->toMediaCollection('poster');

    $poster = NarrativeSections::present($section)->data['poster'];

    expect($poster['src'])->toContain('webp')
        ->and($poster['webp_srcset'])->not->toBeNull()
        ->and($poster['src'])->not->toContain('poster.jpg');

    if ($avif && function_exists('imageavif')) {
        expect($poster['avif_srcset'])->not->toBeNull();
    } else {
        expect($poster['avif_srcset'])->toBeNull();
    }
})->with(['avif on' => true, 'avif off' => false]);
