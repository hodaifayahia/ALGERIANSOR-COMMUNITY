<?php

use App\Enums\Locale;
use App\Enums\PartnerTier;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Models\Organization;
use App\Support\PublicSite\Sections\Presenters\PartnersPresenter;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Partners section presenter (contract §3.2, §2.1): the Phase 2 public organisations grouped by display tier in
 * PartnerTier::order(), logos from the `card` conversion or monogram tiles, the showcase datasets with their tier
 * mapping, and the "become a partner" link.
 */

function presentPartners(?array $options = null, PublicPageKey $page = PublicPageKey::Home, Locale $locale = Locale::Ar): SectionPayload
{
    return app(PartnersPresenter::class)->present(
        ContentFixtures::section(SectionType::Partners, $options ?? ['tiers' => PartnerTier::values(), 'show_agreements' => true, 'show_become_partner' => true], $page),
        ContentFixtures::context($page, $locale),
    );
}

it('groups public active organisations by tier, untiered ones last', function (): void {
    $media = Organization::factory()->public()->tier(PartnerTier::Media)->create(['sort_order' => 1]);
    $strategicSecond = Organization::factory()->public()->tier(PartnerTier::Strategic)->create(['sort_order' => 2]);
    $strategicFirst = Organization::factory()->public()->tier(PartnerTier::Strategic)->create(['sort_order' => 1]);
    $supporting = Organization::factory()->public()->tier(PartnerTier::Supporting)->create();
    $untiered = Organization::factory()->public()->create();
    Organization::factory()->tier(PartnerTier::Strategic)->create();
    Organization::factory()->public()->inactive()->tier(PartnerTier::Strategic)->create();

    $payload = presentPartners();

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['groups'], 'tier'))->toBe(['strategic', 'supporting', 'media', null])
        ->and(array_column($payload->data['groups'][0]['items'], 'id'))->toBe([$strategicFirst->slug, $strategicSecond->slug])
        ->and($payload->data['groups'][1]['items'][0]['id'])->toBe($supporting->slug)
        ->and($payload->data['groups'][2]['items'][0]['id'])->toBe($media->slug)
        ->and($payload->data['groups'][3]['items'][0]['id'])->toBe($untiered->slug)
        ->and($payload->data['agreements'])->toBe([]);
});

it('limits the tiers to those chosen for the section', function (): void {
    Organization::factory()->public()->tier(PartnerTier::Strategic)->create();
    Organization::factory()->public()->tier(PartnerTier::Media)->create();

    $payload = presentPartners(['tiers' => ['media']]);

    expect(array_column($payload->data['groups'], 'tier'))->toBe(['media']);
});

it('uses the card logo conversion, else a monogram tile, and only safe websites', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $withLogo = Organization::factory()->public()->tier(PartnerTier::Strategic)->create([
        'sort_order' => 1,
        'website' => 'https://oasis.example.org',
    ]);
    $withLogo->addMedia(UploadedFile::fake()->image('logo.png', 400, 200))->toMediaCollection(Organization::LOGO_COLLECTION);

    Organization::factory()->public()->tier(PartnerTier::Strategic)->create([
        'sort_order' => 2,
        'name' => ['ar' => 'جمعية النخيل الخضراء', 'fr' => 'Association des palmiers verts', 'en' => 'Green Palms Association'],
        'website' => 'javascript:alert(1)',
    ]);

    [$logo, $monogram] = presentPartners()->data['groups'][0]['items'];

    expect($logo['logo']['src'])->toBe($withLogo->logoUrl('card'))
        ->and($logo['logo']['src'])->toEndWith('.webp')
        ->and($logo['url'])->toBe('https://oasis.example.org')
        ->and($monogram['logo'])->toBeNull()
        ->and($monogram['monogram'])->toBe('AP')
        ->and($monogram['color'])->toBeIn(PartnersPresenter::MONOGRAM_COLORS)
        ->and($monogram['url'])->toBeNull();
});

it('links "become a partner" to the form of the page or to the partnership page', function (): void {
    Organization::factory()->public()->tier(PartnerTier::Strategic)->create();

    ContentFixtures::section(SectionType::PartnerApplicationForm, null, PublicPageKey::ForPartners, ['anchor' => 'apply']);

    expect(presentPartners()->data['become_partner_href'])->toBe(route('partners.apply.create', absolute: false))
        ->and(presentPartners(page: PublicPageKey::ForPartners)->data['become_partner_href'])->toBe('#apply')
        ->and(presentPartners(['show_become_partner' => false], PublicPageKey::About)->data['become_partner_href'])->toBeNull();
});

it('falls back to the demo partners and agreements in showcase environments only', function (): void {
    ContentFixtures::showcaseMode();

    $payload = presentPartners(page: PublicPageKey::About, locale: Locale::Fr);
    $items = collect($payload->data['groups'])->flatMap(fn (array $group): array => $group['items']);

    expect($payload->source)->toBe(SectionSource::Showcase)
        ->and(array_column($payload->data['groups'], 'tier'))->toBe(['strategic', 'supporting', 'media'])
        ->and($items)->toHaveCount(count(ShowcaseRepository::read(ShowcaseDataset::Partners)))
        ->and($items->pluck('url')->filter()->all())->toBe([])
        ->and($items->pluck('logo')->filter()->all())->toBe([])
        ->and($items->pluck('monogram')->every(fn (string $monogram): bool => mb_strlen($monogram) === 2))->toBeTrue()
        ->and($payload->data['agreements'])->toHaveCount(count(ShowcaseRepository::read(ShowcaseDataset::Agreements)))
        ->and($payload->data['agreements'][0]['partner'])->not->toBeNull()
        ->and($payload->data['agreements'][0]['signed_on'])->toMatch('/^\d{4}-\d{2}-\d{2}$/')
        ->and($payload->data['agreements'][0]['expires_on'])->toMatch('/^\d{4}-\d{2}-\d{2}$/');
});

it('maps every showcase tier and the media type to a display tier', function (): void {
    expect(PartnersPresenter::tierFromShowcase(['tier' => 'strategic', 'type' => 'association']))->toBe(PartnerTier::Strategic)
        ->and(PartnersPresenter::tierFromShowcase(['tier' => 'partner', 'type' => 'company']))->toBe(PartnerTier::Supporting)
        ->and(PartnersPresenter::tierFromShowcase(['tier' => 'supporter', 'type' => 'cooperative']))->toBe(PartnerTier::Supporting)
        ->and(PartnersPresenter::tierFromShowcase(['tier' => 'supporter', 'type' => 'media']))->toBe(PartnerTier::Media)
        ->and(PartnersPresenter::tierFromShowcase(['tier' => 'other', 'type' => 'training']))->toBe(PartnerTier::Supporting);

    foreach (ShowcaseRepository::ENUM_FIELDS['partners']['tier'] as $tier) {
        expect(PartnersPresenter::tierFromShowcase(['tier' => $tier]))->toBeInstanceOf(PartnerTier::class);
    }
});

it('omits the demo agreements when the section hides them', function (): void {
    ContentFixtures::showcaseMode();

    expect(presentPartners(['show_agreements' => false])->data['agreements'])->toBe([]);
});

it('is empty in production without public organisations and still invites partners', function (): void {
    ContentFixtures::productionMode();
    Organization::factory()->tier(PartnerTier::Strategic)->create();

    $payload = presentPartners();

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and($payload->data['groups'])->toBe([])
        ->and($payload->data['become_partner_href'])->toBe(route('partners.apply.create', absolute: false));
});
