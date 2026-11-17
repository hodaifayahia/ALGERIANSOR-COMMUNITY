<?php

use App\Enums\AppReleaseStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Filament\Admin\Resources\AppReleases\Pages\CreateAppRelease;
use App\Filament\Admin\Resources\AppReleases\Pages\EditAppRelease;
use App\Filament\Admin\Resources\AppReleases\Pages\ListAppReleases;
use App\Filament\Admin\Resources\AppReleases\Support\ApkArchive;
use App\Filament\Navigation\NavigationGroup;
use App\Models\AppRelease;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * App releases (contract §2.2, §9.2): APK validation (MIME types, `.apk`, ZipArchive entries, size ceiling), size and
 * SHA-256 computed on save, publish / withdraw, delete only drafts, access per role.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    PagesFixtures::fakeDisks();
});

it('sits in the Website group and is refused to the media cell and the other roles', function (): void {
    expect(AppReleaseResource::getNavigationGroup())->toBe(NavigationGroup::Website)
        ->and(AppReleaseResource::getNavigationSort())->toBe(80);

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $this->get(AppReleaseResource::getUrl('index'))->assertOk();
    $this->get(AppReleaseResource::getUrl('create'))->assertOk();

    foreach ([Role::MediaCell, Role::InstitutionAdmin, Role::Teacher, Role::Student, Role::Partner] as $role) {
        $this->actingAs(createUser($role));
        Livewire::test(ListAppReleases::class)->assertForbidden();
    }
});

it('creates a draft from a real APK and computes its size and SHA-256', function (): void {
    $admin = asAdmin();
    $bytes = PagesFixtures::zip();

    Livewire::test(CreateAppRelease::class)
        ->fillForm([
            'version_name' => '1.0.0',
            'version_code' => 100,
            'min_android' => '8.0',
            'changelog' => ['ar' => '- الإصدار الأول', 'fr' => '', 'en' => null],
            'apk' => [UploadedFile::fake()->createWithContent('asr.apk', $bytes)],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $release = AppRelease::query()->where('version_code', 100)->sole();
    $media = $release->getFirstMedia(AppRelease::APK_COLLECTION);

    expect($release->status)->toBe(AppReleaseStatus::Draft)
        ->and($release->created_by)->toBe($admin->id)
        ->and($release->getTranslations('changelog'))->toBe(['ar' => '- الإصدار الأول'])
        ->and($media?->disk)->toBe('local')
        ->and($release->size_bytes)->toBe(strlen($bytes))
        ->and($release->sha256)->toBe(hash('sha256', $bytes));
});

it('refuses a PDF renamed .apk, a ZIP without the APK entries and a file over the ceiling', function (UploadedFile $file): void {
    // A small ceiling, so the oversized file stays under Livewire's own temporary upload limit.
    config(['asr.uploads.apk_max_kb' => 50]);
    asAdmin();

    Livewire::test(CreateAppRelease::class)
        ->fillForm(['version_name' => '1.0.1', 'version_code' => 101, 'min_android' => '8.0', 'apk' => [$file]])
        ->call('create')
        ->assertHasFormErrors(['apk']);

    expect(AppRelease::query()->count())->toBe(0);
})->with([
    'pdf renamed' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('app.apk', "%PDF-1.4\n%fake\n"),
    'plain zip' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('app.apk', PagesFixtures::zip(['readme.txt'])),
    'wrong extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('app.zip', PagesFixtures::zip()),
    'too large' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('app.apk', PagesFixtures::zip())->size(51),
]);

it('explains a refused file with the translated message', function (): void {
    asAdmin();

    $component = Livewire::test(CreateAppRelease::class)
        ->fillForm(['version_name' => '1.0.2', 'version_code' => 102, 'min_android' => '8.0', 'apk' => [UploadedFile::fake()->createWithContent('app.apk', "%PDF-1.4\n")]])
        ->call('create');

    expect(collect($component->errors()->all())->implode(' '))->toContain(__('pages.app_releases.errors.not_an_apk'));
});

it('checks the archive entries', function (): void {
    $apk = tempnam(sys_get_temp_dir(), 'apk');
    file_put_contents($apk, PagesFixtures::zip());
    $zip = tempnam(sys_get_temp_dir(), 'zip');
    file_put_contents($zip, PagesFixtures::zip(['AndroidManifest.xml']));

    expect(ApkArchive::isApk($apk))->toBeTrue()
        ->and(ApkArchive::isApk($zip))->toBeFalse()
        ->and(ApkArchive::isApk('/no/such/file'))->toBeFalse();

    unlink($apk);
    unlink($zip);
});

it('publishes a draft with an APK, withdraws it and refuses to delete it once published', function (): void {
    asAdmin();
    $release = AppRelease::factory()->withApk()->create();
    $empty = AppRelease::factory()->create();

    Livewire::test(ListAppReleases::class)
        ->assertActionHidden(TestAction::make('publish')->table($empty))
        ->callAction(TestAction::make('publish')->table($release));

    expect($release->fresh()?->status)->toBe(AppReleaseStatus::Published)
        ->and($release->fresh()?->published_at)->not->toBeNull()
        ->and(AppRelease::current()?->is($release))->toBeTrue();

    Livewire::test(EditAppRelease::class, ['record' => $release->getRouteKey()])
        ->assertActionHidden('delete')
        ->callAction('withdraw');

    expect($release->fresh()?->status)->toBe(AppReleaseStatus::Withdrawn)
        ->and(AppRelease::current())->toBeNull();

    Livewire::test(EditAppRelease::class, ['record' => $empty->getRouteKey()])
        ->callAction('delete');

    expect($empty->fresh())->toBeNull();
});

it('keeps the version code unique', function (): void {
    asAdmin();
    AppRelease::factory()->create(['version_code' => 200]);

    Livewire::test(CreateAppRelease::class)
        ->fillForm(['version_name' => '2.0.0', 'version_code' => 200, 'min_android' => '8.0'])
        ->call('create')
        ->assertHasFormErrors(['version_code' => 'unique']);
});
