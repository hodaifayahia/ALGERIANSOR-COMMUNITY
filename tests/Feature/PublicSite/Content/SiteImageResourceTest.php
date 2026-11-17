<?php

use App\Enums\Role;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\SiteImages\Pages\EditSiteImage;
use App\Filament\Admin\Resources\SiteImages\Pages\ListSiteImages;
use App\Models\PageSection;
use App\Models\SiteImage;
use App\Support\PublicSite\SiteImageCatalog;
use App\Support\PublicSite\SiteImages;
use Database\Seeders\PublicSiteSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Site images (contract §9.2, §9.4, P3-N, §13.1 T3): the catalogue rows grouped in the admin list, an upload served
 * through re-encoded conversions without EXIF/GPS while the original stays on the private disk, SVG refused, the
 * Arabic alternative text required with an image, and "reset to default".
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->seed(PublicSiteSeeder::class);
});

it('lists every catalogue key, grouped, without create or delete', function (): void {
    ContentFixtures::signInAdmin();

    $test = Livewire::test(ListSiteImages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords(SiteImage::query()->get());

    expect(SiteImage::query()->count())->toBe(count(SiteImageCatalog::keys()))
        ->and(SiteImage::query()->pluck('key')->sort()->values()->all())->toBe(collect(SiteImageCatalog::keys())->sort()->values()->all());

    $test->assertActionDoesNotExist('create');
});

it('serves an uploaded image through public conversions with srcsets, never the original', function (): void {
    ContentFixtures::signInAdmin();
    $image = SiteImage::forKey('placeholder.palms');

    Livewire::test(EditSiteImage::class, ['record' => $image->getRouteKey()])
        ->fillForm([
            'image' => UploadedFile::fake()->image('palms.jpg', 1600, 1000),
            'alt' => ['ar' => 'نخيل في واحة غرداية', 'fr' => 'Palmiers', 'en' => null],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $image->refresh()->getFirstMedia(SiteImage::IMAGE_COLLECTION);
    $source = SiteImages::get('placeholder.palms');

    expect($media?->disk)->toBe('local')
        ->and($media?->conversions_disk)->toBe('public')
        ->and($image->getTranslations('alt'))->toBe(['ar' => 'نخيل في واحة غرداية', 'fr' => 'Palmiers'])
        ->and($source->src)->toEndWith('.webp')
        ->and($source->webpSrcset)->not->toBeNull()
        ->and($source->src)->not->toContain('palms.jpg')
        ->and(Storage::disk('public')->allFiles())->not->toContain($media?->getPathRelativeToRoot())
        ->and(collect(Storage::disk('public')->allFiles())->filter(fn (string $path): bool => basename($path) === 'palms.jpg')->all())->toBe([]);
});

it('removes EXIF and GPS metadata from every public file', function (): void {
    ContentFixtures::signInAdmin();
    $image = SiteImage::forKey('hero.poster');
    $upload = ContentFixtures::jpegWithGps('poster.jpg');

    expect(exif_read_data($upload->getRealPath()))->toHaveKey('GPSLatitude');

    Livewire::test(EditSiteImage::class, ['record' => $image->getRouteKey()])
        ->fillForm(['image' => $upload, 'alt' => ['ar' => 'واحة عند الغروب', 'fr' => null, 'en' => null]])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $image->refresh()->getFirstMedia(SiteImage::IMAGE_COLLECTION);
    $publicFiles = Storage::disk('public')->allFiles();

    expect($media?->disk)->toBe('local')
        ->and(Storage::disk('local')->exists((string) $media?->getPathRelativeToRoot()))->toBeTrue()
        ->and($publicFiles)->not->toBeEmpty();

    foreach ($publicFiles as $path) {
        expect(ContentFixtures::hasGpsMetadata(Storage::disk('public')->path($path)))->toBeFalse("{$path} keeps metadata");
    }
});

it('refuses an SVG upload', function (): void {
    ContentFixtures::signInAdmin();
    $image = SiteImage::forKey('placeholder.water');

    Livewire::test(EditSiteImage::class, ['record' => $image->getRouteKey()])
        ->fillForm([
            'image' => UploadedFile::fake()->createWithContent('water.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'alt' => ['ar' => 'ماء', 'fr' => null, 'en' => null],
        ])
        ->call('save')
        ->assertHasFormErrors(['image']);

    expect($image->refresh()->getMedia(SiteImage::IMAGE_COLLECTION))->toHaveCount(0);
});

it('requires the Arabic alternative text once an image is uploaded', function (): void {
    ContentFixtures::signInAdmin();
    $image = SiteImage::forKey('placeholder.desert');

    Livewire::test(EditSiteImage::class, ['record' => $image->getRouteKey()])
        ->fillForm(['image' => UploadedFile::fake()->image('desert.jpg', 800, 500), 'alt' => ['ar' => '', 'fr' => 'Désert', 'en' => null]])
        ->call('save')
        ->assertHasFormErrors(['alt.ar' => 'required']);

    Livewire::test(EditSiteImage::class, ['record' => $image->getRouteKey()])
        ->fillForm(['alt' => ['ar' => '', 'fr' => 'Désert', 'en' => null]])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('resets an uploaded image to the default artwork', function (): void {
    $admin = ContentFixtures::signInAdmin();
    $image = SiteImage::forKey('contact.map');
    $image->addMedia(UploadedFile::fake()->image('map.jpg', 1200, 800))->toMediaCollection(SiteImage::IMAGE_COLLECTION);

    expect(SiteImages::get('contact.map')->src)->toEndWith('.webp');

    Livewire::test(ListSiteImages::class)
        ->assertActionVisible(TestAction::make('resetToDefault')->table($image))
        ->callAction(TestAction::make('resetToDefault')->table($image));

    expect($image->refresh()->getMedia(SiteImage::IMAGE_COLLECTION))->toHaveCount(0)
        ->and($image->updated_by)->toBe($admin->id)
        ->and(SiteImages::get('contact.map')->src)->toBe(asset('images/site/contact-map.svg'))
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    Livewire::test(ListSiteImages::class)
        ->assertActionHidden(TestAction::make('resetToDefault')->table($image));
});

it('lets the media cell swap images but not teachers or institution administrators', function (Role $role, bool $allowed): void {
    $user = ContentFixtures::signIn(createUser($role));
    $image = SiteImage::forKey('about.story');

    expect($user->can('update', $image))->toBe($allowed);

    $test = Livewire::test(ListSiteImages::class);
    $allowed ? $test->assertSuccessful() : $test->assertForbidden();
})->with([
    'media cell' => [Role::MediaCell, true],
    'teacher' => [Role::Teacher, false],
    'student' => [Role::Student, false],
    'institution admin' => [Role::InstitutionAdmin, false],
]);

it('re-encodes press photos with a JPEG download copy of at most 3000 pixels', function (): void {
    $section = PageSection::factory()->forType(SectionType::PressPhotos)->create();
    $media = $section->addMedia(ContentFixtures::jpegWithGps('team.jpg', 3600, 2400))
        ->withCustomProperties(['credit' => 'ASR'])
        ->toMediaCollection('photos');

    $path = Storage::disk('public')->path($media->getPathRelativeToRoot('download'));
    [$width, $height, $type] = getimagesize($path);

    expect($media->hasGeneratedConversion('download'))->toBeTrue()
        ->and($type)->toBe(IMAGETYPE_JPEG)
        ->and(max($width, $height))->toBeLessThanOrEqual(3000)
        ->and(ContentFixtures::hasGpsMetadata($path))->toBeFalse();
});

it('ships a default artwork for every catalogue key, without text, script or external reference', function (): void {
    foreach (SiteImageCatalog::entries() as $key => $entry) {
        if ($key === SiteImage::OG_DEFAULT_KEY) {
            continue;
        }

        $path = public_path(ltrim($entry['default'], '/'));

        expect($path)->toBeFile("{$key} has no default artwork");

        $svg = (string) file_get_contents($path);

        expect($svg)->toStartWith('<svg xmlns="http://www.w3.org/2000/svg"')
            ->and($svg)->toContain(sprintf('viewBox="0 0 %d %d"', $entry['width'], $entry['height']))
            ->and($svg)->not->toContain('<text')
            ->and($svg)->not->toContain('<script')
            ->and($svg)->not->toContain('<image')
            ->and($svg)->not->toMatch('/(?:href|src)\s*=\s*"(?:https?:)?\/\//i')
            ->and($svg)->not->toMatch('/\son[a-z]+\s*=/i');
    }
});
