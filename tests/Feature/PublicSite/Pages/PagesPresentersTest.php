<?php

use App\Enums\AgreementStatus;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Settings\BrandingSettings;
use App\Settings\CompanyProfileSettings;
use App\Settings\PublicSiteSettings;
use App\Support\Partners\AgreementRegistry;
use App\Support\PublicSite\Sections\SectionRegistry;
use Illuminate\Http\UploadedFile;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * Presenters of the T4 section types (contract §3.2, §3.4): payload shapes in ar and fr, company facts through the
 * placeholder rule (kept in testing, stripped in production, "to fill" badge in preview), unsafe hrefs dropped, the
 * `<key>_lang` fallback marker, app sections with and without a published release.
 */

beforeEach(function (): void {
    PagesFixtures::seedSite();
});

dataset('t4 types', [
    'story_timeline' => [SectionType::StoryTimeline],
    'mission_vision_values' => [SectionType::MissionVisionValues],
    'asr_concept' => [SectionType::AsrConcept],
    'agreement' => [SectionType::Agreement],
    'app_download' => [SectionType::AppDownload],
    'install_guide' => [SectionType::InstallGuide],
    'app_requirements' => [SectionType::AppRequirements],
    'app_permissions' => [SectionType::AppPermissions],
    'app_releases' => [SectionType::AppReleases],
    'app_troubleshooting' => [SectionType::AppTroubleshooting],
    'impact_reports' => [SectionType::ImpactReports],
    'brand_assets' => [SectionType::BrandAssets],
    'brand_colors' => [SectionType::BrandColors],
    'official_descriptions' => [SectionType::OfficialDescriptions],
    'press_photos' => [SectionType::PressPhotos],
    'fact_sheet' => [SectionType::FactSheet],
]);

it('finds the presenter and the form of every T4 type by convention', function (SectionType $type): void {
    $registry = app(SectionRegistry::class);

    expect($registry->presenterFor($type))->toBeInstanceOf($type->presenterClass())
        ->and($registry->formFor($type))->toBe($type->formClass());
})->with('t4 types');

it('shows the seeded placeholders in testing and strips them in production', function (): void {
    $section = PagesFixtures::section(PublicPageKey::About, SectionType::MissionVisionValues);

    $testing = PagesFixtures::present($section, Locale::Ar);
    expect($testing?->data['mission'])->toContain('[TO FILL');

    PagesFixtures::production();

    expect(PagesFixtures::present($section, Locale::Ar))->toBeNull();

    $preview = PagesFixtures::present($section, Locale::Ar, preview: true);
    expect($preview?->data['mission'])->toBe(__('website.preview.to_fill'))
        ->and(json_encode($preview?->data))->not->toContain('[TO FILL');
});

it('presents the mission, vision and values with the language of a fallback text', function (): void {
    PagesFixtures::production();

    $settings = app(CompanyProfileSettings::class);
    $settings->company_mission = ['ar' => 'رسالة الشركة', 'fr' => '[TO FILL: mission]', 'en' => 'The company mission'];
    $settings->company_vision = ['ar' => 'رؤية الشركة', 'fr' => 'La vision', 'en' => 'The vision'];
    $settings->company_values = [
        ['icon' => 'sprout', 'title' => ['ar' => 'التضامن', 'fr' => 'Solidarité'], 'description' => ['ar' => 'نعمل معًا.']],
        ['icon' => 'not-an-icon', 'title' => ['ar' => '[TO FILL: قيمة]'], 'description' => null],
    ];
    $settings->save();

    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::About, SectionType::MissionVisionValues), Locale::Fr);

    expect($payload?->source)->toBe(SectionSource::Static)
        ->and($payload?->data['mission'])->toBe('رسالة الشركة')
        ->and($payload?->data['mission_lang'])->toBe('ar')
        ->and($payload?->data['vision'])->toBe('La vision')
        ->and($payload?->data)->not->toHaveKey('vision_lang')
        ->and($payload?->data['values'])->toHaveCount(1)
        ->and($payload?->data['values'][0])->toMatchArray(['icon' => 'sprout', 'title' => 'Solidarité', 'description' => 'نعمل معًا.', 'description_lang' => 'ar'])
        ->and($payload?->data['mission_label'])->not->toBeNull();
});

it('renders the full story through SafeMarkdown and drops unsafe award links', function (): void {
    $settings = app(CompanyProfileSettings::class);
    $settings->company_full_story = ['ar' => "## القصة\n\n<script>alert(1)</script>\n\n[رابط](javascript:alert(1)) **مهم** <em>نص</em>"];
    $settings->company_awards = [
        ['year' => 2025, 'title' => ['ar' => 'جائزة'], 'issuer' => ['ar' => 'جهة'], 'url' => 'javascript:alert(1)'],
        ['year' => 2026, 'title' => ['ar' => 'جائزة ثانية'], 'issuer' => null, 'url' => 'https://example.test/award'],
    ];
    $settings->save();

    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::About, SectionType::StoryTimeline));

    expect($payload?->data['full_story_html'])->toContain('<strong>مهم</strong>')
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->and($payload?->data['awards'][0]['url'])->toBeNull()
        ->and($payload?->data['awards'][1]['url'])->toBe('https://example.test/award')
        ->and($payload?->data['university']['name'])->not->toBe('')
        ->and($payload?->data['image']['src'])->toEndWith('/images/site/about-story.svg');
});

it('presents the programme concept and returns nothing when no paragraph is left', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::About, SectionType::AsrConcept), Locale::En);

    expect($payload?->data['items'])->toHaveCount(3)
        ->and($payload?->data['items'][0]['title'])->toBe('Learn it');

    $settings = app(CompanyProfileSettings::class);
    $settings->programme_concept = [];
    $settings->save();

    expect(PagesFixtures::present(PagesFixtures::section(PublicPageKey::About, SectionType::AsrConcept)))->toBeNull();
});

it('reads the agreement through AgreementSource and shows signing details only once signed', function (): void {
    $section = PagesFixtures::section(PublicPageKey::About, SectionType::Agreement);
    $section->update(['content' => [...($section->content ?? []), 'link_label' => ['ar' => 'اقرأ المزيد'], 'link_href' => 'javascript:alert(1)']]);

    $agreement = app(AgreementRegistry::class)->primary();
    $agreement?->update(['signed_at' => '2026-10-01']);

    $proposed = PagesFixtures::present($section, Locale::Fr);

    expect($proposed?->data['agreement']['status'])->toBe(AgreementStatus::Proposed->value)
        ->and($proposed?->data['agreement']['is_proposed'])->toBeTrue()
        ->and($proposed?->data['agreement']['signed_at'])->toBeNull()
        ->and($proposed?->data['agreement']['commitments'])->toHaveCount(3)
        ->and($proposed?->data['link_href'])->toBeNull()
        ->and($proposed?->data['link_label'])->toBeNull();

    $agreement?->update(['status' => AgreementStatus::Signed]);

    $signed = PagesFixtures::present($section, Locale::Fr);

    expect($signed?->data['agreement']['signed_at'])->toBe('2026-10-01')
        ->and($signed?->data['agreement']['shows_signing'])->toBeTrue();
});

it('shows the app as coming soon until a release is published, then the download card with a QR code', function (): void {
    PagesFixtures::fakeDisks();
    $section = PagesFixtures::section(PublicPageKey::App, SectionType::AppDownload);

    $before = PagesFixtures::present($section);

    expect($before?->source)->toBe(SectionSource::Static)
        ->and($before?->data['status'])->toBe('prerelease')
        ->and($before?->data['release'])->toBeNull()
        ->and($before?->data['install_guide_anchor'])->toBe('install-guide');

    $release = PagesFixtures::publishedRelease(['version_name' => '1.4.0', 'version_code' => 140]);

    $after = PagesFixtures::present($section);

    expect($after?->source)->toBe(SectionSource::Live)
        ->and($after?->data['status'])->toBe('available')
        ->and($after?->data['release'])->toMatchArray([
            'version' => '1.4.0',
            'version_code' => 140,
            'sha256' => $release->fresh()?->sha256,
            'download_url' => route('app.download'),
        ])
        ->and($after?->data['qr_code'])->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr((string) $after?->data['qr_code'], 26)))->toContain('<svg');
});

it('links Google Play only for a play.google.com https address', function (string $url, ?string $expected): void {
    $settings = app(PublicSiteSettings::class);
    $settings->play_store_url = $url;
    $settings->save();

    expect(PagesFixtures::present(PagesFixtures::section(PublicPageKey::App, SectionType::AppDownload))?->data['play_store_url'])->toBe($expected);
})->with([
    'listing' => ['https://play.google.com/store/apps/details?id=dz.asr.app', 'https://play.google.com/store/apps/details?id=dz.asr.app'],
    'other host' => ['https://evil.test/app', null],
    'javascript' => ['javascript:alert(1)', null],
]);

it('lists the install steps with their screenshots', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::App, SectionType::InstallGuide), Locale::Fr);

    expect(array_column($payload?->data['steps'] ?? [], 'key'))->toBe(['download', 'allow', 'open', 'sign_in'])
        ->and($payload?->data['steps'][1]['title'])->toBe('Autorisez cette source')
        ->and($payload?->data['steps'][0]['image']['src'])->toEndWith('/images/site/install-download.svg')
        ->and($payload?->data['download_url'])->toBeNull();
});

it('hides the size requirement until a release is published', function (): void {
    PagesFixtures::fakeDisks();
    $section = PagesFixtures::section(PublicPageKey::App, SectionType::AppRequirements);

    $before = PagesFixtures::present($section, Locale::En);
    expect($before?->data['items'])->toHaveCount(2)
        ->and(implode(' ', $before?->data['items'] ?? []))->not->toContain('{size}');

    PagesFixtures::publishedRelease();

    $after = PagesFixtures::present($section, Locale::En);
    expect($after?->data['items'])->toHaveCount(3)
        ->and($after?->data['items'][1])->toContain('{size}')
        ->and($after?->data['size_bytes'])->toBeInt();
});

it('presents the app permissions with catalogue icons and the note', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::App, SectionType::AppPermissions));

    expect(array_column($payload?->data['items'] ?? [], 'icon'))->toBe(['camera', 'map-pin', 'bell-ring'])
        ->and($payload?->data['note'])->toBeString();
});

it('lists published releases only, newest first, with the changelog through SafeMarkdown', function (): void {
    PagesFixtures::fakeDisks();
    $section = PagesFixtures::section(PublicPageKey::App, SectionType::AppReleases);

    expect(PagesFixtures::present($section)?->isEmpty())->toBeTrue();

    AppRelease::factory()->create(['version_code' => 10]);
    PagesFixtures::publishedRelease(['version_code' => 20, 'changelog' => ['ar' => "- إصلاح <b>خلل</b>\n- [رابط](javascript:alert(1))"]]);
    PagesFixtures::publishedRelease(['version_code' => 30]);

    $payload = PagesFixtures::present($section);

    expect($payload?->source)->toBe(SectionSource::Live)
        ->and(array_column($payload?->data['releases'] ?? [], 'version_code'))->toBe([30, 20])
        ->and($payload?->data['releases'][0]['is_current'])->toBeTrue()
        ->and($payload?->data['releases'][1]['is_current'])->toBeFalse()
        ->and($payload?->data['releases'][1]['changelog_html'])->toContain('<li>')->not->toContain('<b>')->not->toContain('javascript:');
});

it('presents the troubleshooting answers', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::App, SectionType::AppTroubleshooting), Locale::En);

    expect($payload?->data['items'])->toHaveCount(3)
        ->and($payload?->data['items'][0])->toHaveKeys(['key', 'question', 'answer']);
});

it('lists the uploaded impact reports newest year first', function (): void {
    PagesFixtures::fakeDisks();
    $section = PagesFixtures::section(PublicPageKey::Impact, SectionType::ImpactReports);

    expect(PagesFixtures::present($section)?->isEmpty())->toBeTrue();

    $section->addMedia(UploadedFile::fake()->createWithContent('2025.pdf', "%PDF-1.4\n%report 2025\n"))
        ->withCustomProperties(['title' => ['ar' => 'تقرير 2025', 'fr' => 'Rapport 2025'], 'year' => 2025])
        ->toMediaCollection('reports');
    $section->addMedia(UploadedFile::fake()->createWithContent('2026.pdf', "%PDF-1.4\n%report 2026\n"))
        ->withCustomProperties(['title' => ['ar' => 'تقرير 2026'], 'year' => 2026])
        ->toMediaCollection('reports');

    $payload = PagesFixtures::present($section->fresh() ?? $section, Locale::Fr);

    expect($payload?->source)->toBe(SectionSource::Live)
        ->and(array_column($payload?->data['reports'] ?? [], 'year'))->toBe([2026, 2025])
        ->and($payload?->data['reports'][0])->toMatchArray(['title' => 'تقرير 2026', 'title_lang' => 'ar'])
        ->and($payload?->data['reports'][1]['title'])->toBe('Rapport 2025')
        ->and($payload?->data['reports'][1]['url'])->toContain('/storage/');
});

it('offers the bundled logos for download and shows the university for display only', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::MediaKit, SectionType::BrandAssets));

    expect($payload?->data['logos'])->toHaveCount(1)
        ->and(array_column($payload?->data['logos'][0]['downloads'], 'format'))->toBe(['png', 'webp'])
        ->and($payload?->data['university'])->toHaveKeys(['name', 'logo'])
        ->and($payload?->data['university']['logo'])->toBeNull()
        ->and(json_encode($payload?->data))->not->toContain('download_university');
});

it('follows the brand colours of the branding settings', function (): void {
    $branding = app(BrandingSettings::class);
    $branding->primary_color = '#123456';
    $branding->save();

    $colors = PagesFixtures::present(PagesFixtures::section(PublicPageKey::MediaKit, SectionType::BrandColors), Locale::Fr)?->data['colors'];

    expect($colors)->toHaveCount(5)
        ->and($colors[0])->toMatchArray(['token' => 'primary-600', 'hex' => '#123456', 'name' => 'Turquoise', 'rgb' => '18, 52, 86']);
});

it('presents the official descriptions and the press facts without placeholders in production', function (): void {
    PagesFixtures::production();

    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::MediaKit, SectionType::OfficialDescriptions), Locale::En);

    expect(array_column($payload?->data['descriptions'] ?? [], 'key'))->toBe(['short', 'medium', 'long'])
        ->and($payload?->data['boilerplates'])->toBe([])
        ->and($payload?->data['facts']['legal_form'])->toBeNull()
        ->and(json_encode($payload?->data))->not->toContain('[TO FILL');
});

it('shows uploaded press photos from their conversions with a JPEG download', function (): void {
    PagesFixtures::fakeDisks();
    $section = PagesFixtures::section(PublicPageKey::MediaKit, SectionType::PressPhotos);

    expect(PagesFixtures::present($section)?->isEmpty())->toBeTrue();

    $section->addMedia(UploadedFile::fake()->image('team.jpg', 1200, 800))
        ->withCustomProperties(['credit' => 'ASR'])
        ->toMediaCollection('photos');

    $photo = PagesFixtures::present($section->fresh() ?? $section)?->data['photos'][0];

    expect($photo['credit'])->toBe('ASR')
        ->and($photo['image']['src'])->toContain('/storage/')->not->toEndWith('team.jpg')
        ->and($photo['download_url'])->toEndWith('.jpg');
});

it('links the fact sheet of the page locale with the date of the figures', function (): void {
    $payload = PagesFixtures::present(PagesFixtures::section(PublicPageKey::MediaKit, SectionType::FactSheet), Locale::Fr);

    expect($payload?->data['url'])->toBe(route('fr.media-kit.fact-sheet'))
        ->and($payload?->data['generated_at'])->toBeString();
});

it('renders the about, app, impact and media kit pages through the builder', function (PublicPageKey $page): void {
    $this->get(route($page->routeName()))
        ->assertOk()
        ->assertInertia(fn ($inertia) => $inertia->component('public/Page')->where('pageKey', $page->value));
})->with([
    'about' => [PublicPageKey::About],
    'app' => [PublicPageKey::App],
    'impact' => [PublicPageKey::Impact],
    'media kit' => [PublicPageKey::MediaKit],
]);
