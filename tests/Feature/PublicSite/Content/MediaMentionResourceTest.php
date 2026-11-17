<?php

use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Filament\Admin\Resources\MediaMentions\Pages\CreateMediaMention;
use App\Filament\Admin\Resources\MediaMentions\Pages\EditMediaMention;
use App\Filament\Admin\Resources\MediaMentions\Pages\ListMediaMentions;
use App\Models\MediaMention;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Media mentions resource (contract §9.2): create, edit, delete, http(s) links only and the raster outlet logo.
 */

/**
 * @return array<string, mixed>
 */
function mediaMentionFormData(array $overrides = []): array
{
    return array_replace([
        'kind' => MediaMentionKind::Radio->value,
        'published_on' => '2026-10-02',
        'language' => Locale::Ar->value,
        'url' => 'https://radio.example.test/emission',
        'sort_order' => 0,
        'is_published' => true,
        'outlet' => ['ar' => 'إذاعة غرداية', 'fr' => 'Radio Ghardaïa', 'en' => null],
        'title' => ['ar' => 'حصة عن التطوع الطلابي', 'fr' => null, 'en' => null],
    ], $overrides);
}

it('creates and edits a media mention', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateMediaMention::class)
        ->fillForm(mediaMentionFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $mention = MediaMention::query()->sole();

    expect($mention)
        ->kind->toBe(MediaMentionKind::Radio)
        ->language->toBe(Locale::Ar)
        ->url->toBe('https://radio.example.test/emission')
        ->and($mention->published_on?->toDateString())->toBe('2026-10-02')
        ->and($mention->getTranslation('outlet', 'fr'))->toBe('Radio Ghardaïa');

    Livewire::test(EditMediaMention::class, ['record' => $mention->getRouteKey()])
        ->fillForm(['is_published' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($mention->refresh()->is_published)->toBeFalse();
});

it('refuses links that are not http or https', function (string $url): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateMediaMention::class)
        ->fillForm(mediaMentionFormData(['url' => $url]))
        ->call('create')
        ->assertHasFormErrors(['url']);

    expect(MediaMention::query()->count())->toBe(0);
})->with([
    'script' => ['javascript:alert(1)'],
    'data' => ['data:text/html,<b>x</b>'],
    'ftp' => ['ftp://files.example.test/a'],
]);

it('requires the outlet and the headline in Arabic', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateMediaMention::class)
        ->fillForm(mediaMentionFormData(['outlet' => ['ar' => '', 'fr' => 'Radio', 'en' => null], 'title' => ['ar' => '', 'fr' => null, 'en' => null]]))
        ->call('create')
        ->assertHasFormErrors(['outlet.ar' => 'required', 'title.ar' => 'required']);
});

it('stores the outlet logo privately and refuses SVG', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();
    $mention = MediaMention::factory()->create();

    Livewire::test(EditMediaMention::class, ['record' => $mention->getRouteKey()])
        ->fillForm(['outlet_logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])
        ->call('save')
        ->assertHasFormErrors(['outlet_logo']);

    Livewire::test(EditMediaMention::class, ['record' => $mention->getRouteKey()])
        ->fillForm(['outlet_logo' => UploadedFile::fake()->image('logo.png', 300, 300)])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($mention->refresh()->getFirstMedia(MediaMention::OUTLET_LOGO_COLLECTION)?->disk)->toBe('local');
});

it('deletes a media mention', function (): void {
    ContentFixtures::signInAdmin();
    $mention = MediaMention::factory()->create();

    Livewire::test(ListMediaMentions::class)
        ->callAction(TestAction::make('delete')->table($mention));

    expect(MediaMention::query()->count())->toBe(0);
});
