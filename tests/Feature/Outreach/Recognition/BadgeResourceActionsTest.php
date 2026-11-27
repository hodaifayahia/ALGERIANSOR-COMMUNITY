<?php

use App\Enums\BadgeMetric;
use App\Enums\Role;
use App\Filament\Admin\Resources\Badges\BadgeResource;
use App\Filament\Admin\Resources\Badges\Pages\EditBadge;
use App\Filament\Admin\Resources\Badges\Pages\ListBadges;
use App\Models\Badge;
use App\Models\User;
use App\Models\UserBadge;
use App\Settings\FeatureSettings;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * BadgeResource's edit form and destructive actions (Phase 8 contract §8.2, BadgePolicy): saving the catalogue entry,
 * soft deleting it (holders kept), restoring it and deleting it permanently (holders removed), from the edit page and
 * the list. Only administrators with the `*:Badge` permissions manage the catalogue.
 */

beforeEach(function (): void {
    $features = app(FeatureSettings::class);
    $features->gamification = true;
    $features->save();

    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    $this->badge = Badge::factory()->create(['key' => 'volunteer_star']);
    $this->holder = createUser(Role::Student);
    $this->badge->users()->attach($this->holder->getKey(), ['awarded_at' => now()]);
});

it('saves the edit form of a badge', function (): void {
    Livewire::test(EditBadge::class, ['record' => $this->badge->uuid])
        ->fillForm([
            'name' => ['ar' => 'نجم التطوع', 'fr' => 'Étoile du bénévolat', 'en' => 'Volunteering star'],
            'color' => 'success',
            'metric' => BadgeMetric::EventsAttended->value,
            'threshold' => 5,
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->badge->refresh())
        ->key->toBe('volunteer_star')
        ->color->toBe('success')
        ->metric->toBe(BadgeMetric::EventsAttended)
        ->threshold->toBe(5)
        ->is_active->toBeFalse()
        ->and($this->badge->getTranslations('name'))->toBe(['ar' => 'نجم التطوع', 'fr' => 'Étoile du bénévolat', 'en' => 'Volunteering star']);
});

it('refuses a key already used by another badge and a rule without threshold', function (): void {
    Badge::factory()->create(['key' => 'green_campus']);

    Livewire::test(EditBadge::class, ['record' => $this->badge->uuid])
        ->fillForm(['key' => 'green_campus', 'metric' => BadgeMetric::TotalPoints->value, 'threshold' => null])
        ->call('save')
        ->assertHasFormErrors(['key' => 'unique', 'threshold']);

    expect($this->badge->refresh())
        ->key->toBe('volunteer_star')
        ->threshold->toBe(100);
});

it('deletes a badge from its edit page and keeps its holders', function (): void {
    Livewire::test(EditBadge::class, ['record' => $this->badge->uuid])
        ->assertActionHidden(RestoreAction::class)
        ->assertActionHidden(ForceDeleteAction::class)
        ->callAction(DeleteAction::class)
        ->assertRedirect(BadgeResource::getUrl('index'));

    $this->assertSoftDeleted($this->badge);

    expect(UserBadge::query()->where('badge_id', $this->badge->getKey())->pluck('user_id')->all())->toBe([$this->holder->getKey()]);
});

it('restores and permanently deletes a deleted badge from its edit page', function (): void {
    $this->badge->delete();

    Livewire::test(EditBadge::class, ['record' => $this->badge->uuid])
        ->assertActionHidden(DeleteAction::class)
        ->callAction(RestoreAction::class);

    $this->assertNotSoftDeleted($this->badge);

    $this->badge->delete();

    Livewire::test(EditBadge::class, ['record' => $this->badge->uuid])
        ->callAction(ForceDeleteAction::class)
        ->assertRedirect(BadgeResource::getUrl('index'));

    $this->assertModelMissing($this->badge);

    expect(UserBadge::query()->where('badge_id', $this->badge->getKey())->exists())->toBeFalse();
});

it('deletes, restores and permanently deletes a badge from the list', function (): void {
    Livewire::test(ListBadges::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($this->badge));

    $this->assertSoftDeleted($this->badge);

    Livewire::test(ListBadges::class)
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$this->badge])
        ->callAction(TestAction::make(RestoreAction::class)->table($this->badge));

    $this->assertNotSoftDeleted($this->badge);

    $this->badge->delete();

    Livewire::test(ListBadges::class)
        ->filterTable('trashed', false)
        ->callAction(TestAction::make(ForceDeleteAction::class)->table($this->badge));

    $this->assertModelMissing($this->badge);
});

it('keeps the catalogue read-only for an institution administrator', function (): void {
    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

    $this->get(BadgeResource::getUrl('edit', ['record' => $this->badge->uuid]))->assertForbidden();

    Livewire::test(ListBadges::class)
        ->assertCanSeeTableRecords([$this->badge])
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($this->badge));

    $this->assertNotSoftDeleted($this->badge);
});
