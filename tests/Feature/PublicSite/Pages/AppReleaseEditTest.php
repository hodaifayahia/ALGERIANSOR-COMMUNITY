<?php

use App\Enums\AppReleaseStatus;
use App\Filament\Admin\Resources\AppReleases\Pages\EditAppRelease;
use App\Models\AppRelease;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * The edit form of AppReleaseResource (contract §2.2, §9.2): saving the version and changelog keeps the lifecycle
 * fields (status, publication date, downloads) untouched, a replaced APK refreshes the size and SHA-256, and the version
 * code stays unique.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    PagesFixtures::fakeDisks();
    asAdmin();
});

it('saves the version and the changelog of a release without touching its lifecycle', function (): void {
    $release = PagesFixtures::publishedRelease(['version_code' => 300, 'download_count' => 42]);
    $publishedAt = $release->published_at?->toDateTimeString();
    $sha256 = $release->sha256;
    $size = $release->size_bytes;

    Livewire::test(EditAppRelease::class, ['record' => $release->getRouteKey()])
        ->fillForm([
            'version_name' => '3.0.1',
            'version_code' => 301,
            'min_android' => '9.0',
            'changelog' => ['ar' => '- إصلاح تسجيل الدخول', 'fr' => '- Connexion corrigée', 'en' => ''],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($release->refresh())
        ->version_name->toBe('3.0.1')
        ->version_code->toBe(301)
        ->min_android->toBe('9.0')
        ->status->toBe(AppReleaseStatus::Published)
        ->download_count->toBe(42)
        ->sha256->toBe($sha256)
        ->size_bytes->toBe($size)
        ->and($release->published_at?->toDateTimeString())->toBe($publishedAt)
        ->and($release->getTranslations('changelog'))->toBe(['ar' => '- إصلاح تسجيل الدخول', 'fr' => '- Connexion corrigée']);
});

it('refreshes the size and checksum when the APK is replaced', function (): void {
    $release = AppRelease::factory()->withApk()->create();
    $bytes = PagesFixtures::zip(['AndroidManifest.xml', 'classes.dex', 'resources.arsc']);

    Livewire::test(EditAppRelease::class, ['record' => $release->getRouteKey()])
        ->fillForm(['apk' => [UploadedFile::fake()->createWithContent('asr-2.apk', $bytes)]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($release->refresh())
        ->size_bytes->toBe(strlen($bytes))
        ->sha256->toBe(hash('sha256', $bytes))
        ->and($release->getMedia(AppRelease::APK_COLLECTION))->toHaveCount(1);
});

it('keeps the version code unique and the version name well formed on edit', function (): void {
    AppRelease::factory()->create(['version_code' => 500]);
    $release = AppRelease::factory()->create(['version_code' => 400, 'version_name' => '4.0.0']);

    Livewire::test(EditAppRelease::class, ['record' => $release->getRouteKey()])
        ->fillForm(['version_code' => 500, 'version_name' => 'four'])
        ->call('save')
        ->assertHasFormErrors(['version_code' => 'unique', 'version_name' => 'regex']);

    expect($release->refresh())
        ->version_code->toBe(400)
        ->version_name->toBe('4.0.0');

    Livewire::test(EditAppRelease::class, ['record' => $release->getRouteKey()])
        ->fillForm(['version_name' => '4.0.1'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($release->refresh()->version_name)->toBe('4.0.1');
});
