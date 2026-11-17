<?php

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Sections\GenericSectionForm;
use App\Models\SiteImage;
use App\Support\PublicSite\IconCatalog;
use App\Support\PublicSite\Sections\Presenters\FallbackPresenter;
use App\Support\PublicSite\Sections\SectionRegistry;
use App\Support\PublicSite\SiteImageCatalog;
use App\Support\PublicSite\SiteImages;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Icon catalogue parity, site image catalogue and reader, and the convention-based section registry (contract
 * §2.4, §9.4, §10.5, P3-B).
 */

it('lists exactly the same icons in PHP and in resources/js/lib/icons.ts', function (): void {
    $source = (string) file_get_contents(resource_path('js/lib/icons.ts'));
    preg_match('/export const icons = \{(.*?)\} as const/s', $source, $block);
    preg_match_all("/^\s*'?([a-z0-9-]+)'?\s*:/m", $block[1] ?? '', $matches);

    $typescript = $matches[1];
    $php = IconCatalog::NAMES;
    sort($typescript);
    sort($php);

    expect($typescript)->toBe($php)
        ->and(IconCatalog::NAMES)->toHaveCount(50)
        ->and(IconCatalog::normalize('unknown-icon'))->toBe('circle-help');
});

it('catalogues every site image key with a default artwork path and size', function (): void {
    $entries = SiteImageCatalog::entries();

    expect($entries)->toHaveKeys([
        'placeholder.palms', 'placeholder.energy', 'hero.poster', 'app.screen.feed', 'app.screen.badges',
        'feature.community.web', 'feature.badges_certificates.app', 'how_it_works.video_poster', 'contact.map',
        'about.story', 'install.download', 'install.sign_in', 'og.default',
    ])
        ->and($entries['hero.poster'])->toBe(['group' => 'hero', 'default' => '/images/site/hero-poster.svg', 'width' => 1920, 'height' => 1080])
        ->and($entries['og.default']['default'])->toBe('/images/site/og-default.png')
        ->and(count($entries))->toBe(16 + 1 + 5 + 18 + 1 + 1 + 1 + 4 + 1);
});

it('reads the catalogue default until an image is uploaded', function (): void {
    $this->seed(PublicSiteSeeder::class);

    $image = SiteImages::get('hero.poster', 'Poster');

    expect($image->toArray())->toBe([
        'src' => asset('images/site/hero-poster.svg'),
        'webp_srcset' => null,
        'avif_srcset' => null,
        'width' => 1920,
        'height' => 1080,
        'alt' => 'Poster',
    ]);
});

it('reads the re-encoded conversions of an uploaded image, never the original', function (): void {
    Storage::fake('public');
    Storage::fake('local');
    config(['asr.images.avif' => false]);
    $this->seed(PublicSiteSeeder::class);

    $row = SiteImage::forKey('about.story');
    $row?->addMedia(UploadedFile::fake()->image('story.jpg', 1600, 1000))->toMediaCollection(SiteImage::IMAGE_COLLECTION);

    $image = SiteImages::get('about.story', 'Story');

    expect($image->src)->toEndWith('.webp')
        ->and($image->src)->not->toContain('story.jpg')
        ->and($image->webpSrcset)->not->toBeNull()
        ->and($image->webpSrcset)->not->toContain('data:');
});

it('refuses unknown site image keys', function (): void {
    SiteImages::get('nope.key');
})->throws(InvalidArgumentException::class);

it('falls back to the generic presenter and form when a type has none', function (): void {
    $registry = app(SectionRegistry::class);
    $withoutClasses = collect(SectionType::cases())->first(fn (SectionType $type): bool => ! class_exists($type->presenterClass()));

    expect(SectionType::WhoWeAre->presenterClass())->toBe('App\\Support\\PublicSite\\Sections\\Presenters\\WhoWeArePresenter')
        ->and(SectionType::WhoWeAre->formClass())->toBe('App\\Filament\\Admin\\Resources\\PublicPages\\Sections\\WhoWeAreSectionForm')
        ->and(SectionType::WhoWeAre->component())->toBe('WhoWeAreSection');

    if ($withoutClasses !== null) {
        expect($registry->presenterFor($withoutClasses))->toBeInstanceOf(FallbackPresenter::class);
    }

    $withoutForm = collect(SectionType::cases())->first(fn (SectionType $type): bool => ! class_exists($type->formClass()));

    if ($withoutForm !== null) {
        expect($registry->formFor($withoutForm))->toBe(GenericSectionForm::class);
    }
});

it('builds the generic section form fields', function (): void {
    $names = collect(GenericSectionForm::components())
        ->map(fn (object $component): ?string => method_exists($component, 'getName') ? $component->getName() : null)
        ->filter()
        ->values()
        ->all();

    expect($names)->toContain('anchor', 'empty_behaviour');
});
