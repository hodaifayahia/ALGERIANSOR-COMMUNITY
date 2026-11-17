<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\Pages\ListPublicPages;
use App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage;
use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Models\PublicPage;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * Public pages resource (contract §9.2): access per role, SEO metadata per locale, the Open Graph image upload and
 * the admin preview (signed URL per locale, width and hero variant).
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    PagesFixtures::seedSite();
});

it('opens the list, edit and preview pages for the roles holding the website permissions', function (Role $role): void {
    $this->actingAs($role === Role::Admin ? User::factory()->admin()->withTwoFactor()->create() : createUser($role));
    $page = PagesFixtures::page(PublicPageKey::About);

    $this->get(PublicPageResource::getUrl('index'))->assertOk();
    $this->get(PublicPageResource::getUrl('edit', ['record' => $page]))->assertOk();
    $this->get(PublicPageResource::getUrl('preview', ['record' => $page]))->assertOk();
})->with([
    'admin' => [Role::Admin],
    'media cell' => [Role::MediaCell],
]);

it('refuses the public pages to every other role', function (Role $role): void {
    $this->actingAs(createUser($role));
    $page = PagesFixtures::page(PublicPageKey::About);

    expect($this->get(PublicPageResource::getUrl('index'))->status())->not->toBe(200)
        ->and($this->get(PublicPageResource::getUrl('preview', ['record' => $page]))->status())->not->toBe(200);

    Livewire::test(ListPublicPages::class)->assertForbidden();
    Livewire::test(EditPublicPage::class, ['record' => $page->getRouteKey()])->assertForbidden();
    Livewire::test(PreviewPublicPage::class, ['record' => $page->getRouteKey()])->assertForbidden();
})->with([
    'institution admin' => [Role::InstitutionAdmin],
    'teacher' => [Role::Teacher],
    'student' => [Role::Student],
    'partner' => [Role::Partner],
]);

it('lists every page without create or delete actions', function (): void {
    asAdmin();

    Livewire::test(ListPublicPages::class)
        ->assertCanSeeTableRecords(PublicPage::query()->get())
        ->assertActionDoesNotExist('create');
});

it('saves the SEO metadata of each locale and the indexing switch', function (): void {
    $admin = asAdmin();
    $page = PagesFixtures::page(PublicPageKey::Impact);

    Livewire::test(EditPublicPage::class, ['record' => $page->getRouteKey()])
        ->fillForm([
            'meta_title' => ['ar' => '  الأثر  ', 'fr' => 'Impact', 'en' => ''],
            'meta_description' => ['ar' => 'أرقام البرنامج.', 'fr' => '', 'en' => 'Programme figures.'],
            'is_indexable' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->getTranslations('meta_title'))->toBe(['ar' => 'الأثر', 'fr' => 'Impact'])
        ->and($page->getTranslations('meta_description'))->toBe(['ar' => 'أرقام البرنامج.', 'en' => 'Programme figures.'])
        ->and($page->is_indexable)->toBeFalse()
        ->and($page->updated_by)->toBe($admin->id);
});

it('requires the Arabic page title', function (): void {
    asAdmin();

    Livewire::test(EditPublicPage::class, ['record' => PagesFixtures::page(PublicPageKey::About)->getRouteKey()])
        ->fillForm(['meta_title' => ['ar' => '', 'fr' => 'À propos', 'en' => null]])
        ->call('save')
        ->assertHasFormErrors(['meta_title.ar' => 'required']);
});

it('uploads a raster Open Graph image and refuses SVG', function (): void {
    PagesFixtures::fakeDisks();
    asAdmin();
    $page = PagesFixtures::page(PublicPageKey::Contact);

    Livewire::test(EditPublicPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['og_image' => [UploadedFile::fake()->createWithContent('og.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]])
        ->call('save')
        ->assertHasFormErrors(['og_image']);

    Livewire::test(EditPublicPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['og_image' => [UploadedFile::fake()->image('og.jpg', 1200, 630)]])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $page->fresh()?->getFirstMedia(PublicPage::OG_IMAGE_COLLECTION);

    expect($media)->not->toBeNull()
        ->and($media?->disk)->toBe('local')
        ->and($media?->hasGeneratedConversion('og'))->toBeTrue();
});

it('builds a signed preview URL per locale and variant and switches the width', function (): void {
    asAdmin();
    $page = PagesFixtures::page(PublicPageKey::Home);

    $component = Livewire::test(PreviewPublicPage::class, ['record' => $page->getRouteKey()])
        ->assertOk()
        ->assertSee(e(PreviewPublicPage::signedUrl($page, Locale::Ar)), false)
        ->call('setPreviewLocale', 'fr')
        ->call('setPreviewVariant', 'b')
        ->call('setPreviewWidth', 360)
        ->assertSet('previewWidth', 360)
        ->call('setPreviewWidth', 999)
        ->assertSet('previewWidth', 1280);

    $url = $component->instance()->previewUrl();
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($query)->toMatchArray(['locale' => 'fr', 'variant' => 'b'])
        ->and($query)->toHaveKeys(['expires', 'signature']);

    $this->get($url)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn ($inertia) => $inertia->component('public/Page')->where('preview.locale', 'fr')->where('preview.variant', 'b'));
});

it('shows hidden sections in the preview only', function (): void {
    asAdmin();
    $home = PagesFixtures::page(PublicPageKey::Home);

    $this->get(PreviewPublicPage::signedUrl($home, Locale::Ar))
        ->assertInertia(fn ($inertia) => $inertia->where('preview.hidden_count', 2));
});
