<?php

use App\Enums\TeamGroup;
use App\Filament\Admin\Resources\TeamMembers\Actions\WithdrawTeamMemberConsentAction;
use App\Filament\Admin\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Admin\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Admin\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Models\Activity;
use App\Models\TeamMember;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Team members resource (contract §9.2, §8.5): create and validation (LinkedIn links on linkedin.com only), the photo
 * only with recorded consent, consent withdrawal, and reordering.
 */

/**
 * @return array<string, mixed>
 */
function teamMemberFormData(array $overrides = []): array
{
    return array_replace([
        'group' => TeamGroup::Community->value,
        'name_ar' => 'أمينة قاسمي',
        'name_latin' => 'Amina Kacemi',
        'linkedin_url' => null,
        'role' => ['ar' => 'منسّقة البرنامج', 'fr' => 'Coordinatrice du programme', 'en' => null],
        'bio' => ['ar' => null, 'fr' => null, 'en' => null],
        'photo_consent_at' => null,
        'is_published' => true,
        'sort_order' => 1,
    ], $overrides);
}

it('creates a team member', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateTeamMember::class)
        ->fillForm(teamMemberFormData(['linkedin_url' => 'https://www.linkedin.com/in/amina']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(TeamMember::query()->sole())
        ->name_latin->toBe('Amina Kacemi')
        ->group->toBe(TeamGroup::Community)
        ->linkedin_url->toBe('https://www.linkedin.com/in/amina')
        ->and(TeamMember::query()->sole()->getTranslation('role', 'fr'))->toBe('Coordinatrice du programme');
});

it('accepts LinkedIn links on linkedin.com only', function (string $url): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateTeamMember::class)
        ->fillForm(teamMemberFormData(['linkedin_url' => $url]))
        ->call('create')
        ->assertHasFormErrors(['linkedin_url']);

    expect(TeamMember::query()->count())->toBe(0);
})->with([
    'script' => ['javascript:alert(1)'],
    'data' => ['data:text/html,x'],
    'other host' => ['https://linkedin.example.test/in/amina'],
    'plain http path' => ['//www.linkedin.com/in/amina'],
]);

it('requires both names and the Arabic role', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateTeamMember::class)
        ->fillForm(teamMemberFormData(['name_ar' => '', 'name_latin' => '', 'role' => ['ar' => '', 'fr' => null, 'en' => null]]))
        ->call('create')
        ->assertHasFormErrors(['name_ar' => 'required', 'name_latin' => 'required', 'role.ar' => 'required']);
});

it('offers the photo upload only once photo consent is recorded', function (): void {
    ContentFixtures::signInAdmin();
    $member = TeamMember::factory()->create();

    Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
        ->assertFormFieldHidden('photo')
        ->fillForm(['photo_consent_at' => now()->subDay()->format('Y-m-d H:i:s')])
        ->assertFormFieldVisible('photo');
});

it('deletes the photo when the consent date is cleared', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();

    $member = TeamMember::factory()->withPhotoConsent()->create();
    $member->addMedia(UploadedFile::fake()->image('face.jpg', 400, 400))->toMediaCollection(TeamMember::PHOTO_COLLECTION);

    Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
        ->fillForm(['photo_consent_at' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->refresh()->getMedia(TeamMember::PHOTO_COLLECTION))->toHaveCount(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('withdraws consent: photo deleted, consent cleared, unpublished, logged', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();

    $member = TeamMember::factory()->published()->withPhotoConsent()->create();
    $member->addMedia(UploadedFile::fake()->image('face.jpg', 400, 400))->toMediaCollection(TeamMember::PHOTO_COLLECTION);

    Livewire::test(ListTeamMembers::class)
        ->callAction(TestAction::make('withdrawConsent')->table($member));

    $member->refresh();
    $entry = Activity::query()->withoutGlobalScopes()->where('event', WithdrawTeamMemberConsentAction::EVENT)->sole();

    expect($member)
        ->photo_consent_at->toBeNull()
        ->is_published->toBeFalse()
        ->and($member->getMedia(TeamMember::PHOTO_COLLECTION))->toHaveCount(0)
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($entry->subject_id)->toBe($member->id)
        ->and($entry->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->where('subject_id', $member->id)->where('event', 'updated')->exists())->toBeFalse();
});

it('reorders members and bumps the public content version', function (): void {
    ContentFixtures::signInAdmin();
    $first = TeamMember::factory()->create(['sort_order' => 1]);
    $second = TeamMember::factory()->create(['sort_order' => 2]);
    $version = ContentVersion::current();

    Livewire::test(ListTeamMembers::class)
        ->call('reorderTable', [(string) $second->getKey(), (string) $first->getKey()]);

    expect($second->refresh()->sort_order)->toBeLessThan($first->refresh()->sort_order)
        ->and(ContentVersion::current())->toBeGreaterThan($version);
});
