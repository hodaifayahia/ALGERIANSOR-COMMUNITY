<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Settings\PublicSiteSettings;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * app_showcase (contract §3.2, §0.1.4): "coming soon" until a published release with an APK exists, then the
 * release facts, the download URL and the QR code; Google Play only from a play.google.com URL.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    Storage::fake('local');
});

it('presents the pre-release block while no release is published', function (): void {
    AppRelease::factory()->create();

    $section = NarrativeSections::section(SectionType::AppShowcase);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('static')
        ->and($ar->data)->toHaveKeys(['status', 'screens', 'advantages_heading', 'advantages', 'release', 'play_store_url', 'install_href', 'prerelease'])
        ->and($ar->data['status'])->toBe('prerelease')
        ->and($ar->data['release'])->toBeNull()
        ->and($ar->data['screens'])->toHaveCount(5)
        ->and($ar->data['screens'][0]['image']['src'])->toEndWith('/images/site/app-screen-feed.svg')
        ->and($ar->data['advantages'])->toHaveCount(5)
        ->and($ar->data['prerelease']['cta_href'])->toBe('#news-social')
        ->and($fr->data['install_href'])->toBe('/fr/app#install-guide');
});

it('presents the current release with its download URL once published', function (): void {
    $release = AppRelease::factory()->published()->withApk()->create(['version_name' => '1.2.0']);

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::AppShowcase, PublicPageKey::App), Locale::En);

    expect($payload->source->value)->toBe('live')
        ->and($payload->data['status'])->toBe('available')
        ->and($payload->data['prerelease'])->toBeNull()
        ->and($payload->data['install_href'])->toBe('#install-guide')
        ->and($payload->data['release'])->toMatchArray([
            'version' => '1.2.0',
            'size_bytes' => $release->size_bytes,
            'download_url' => route('app.download'),
        ])
        ->and($payload->data['release'])->toHaveKey('qr');

    if ($payload->data['release']['qr'] !== null) {
        expect($payload->data['release']['qr'])->toStartWith('data:image/svg+xml;base64,');
    }
});

it('offers Google Play only for a play.google.com address', function (): void {
    $section = NarrativeSections::section(SectionType::AppShowcase);

    PublicSiteSettings::fake(['play_store_url' => 'https://play.google.com/store/apps/details?id=dz.asr']);
    expect(NarrativeSections::present($section)->data['play_store_url'])->toBe('https://play.google.com/store/apps/details?id=dz.asr');

    PublicSiteSettings::fake(['play_store_url' => 'https://evil.test/app']);
    expect(NarrativeSections::present($section)->data['play_store_url'])->toBeNull();
});

it('links the pre-release call to action to the home newsletter from the app page', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::AppShowcase, PublicPageKey::App), Locale::Fr);

    expect($payload->data['prerelease']['cta_href'])->toBe('/fr#news-social');
});
