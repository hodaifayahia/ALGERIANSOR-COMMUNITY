<?php

use App\Enums\PitchDayStatus;
use App\Filament\Admin\Resources\PitchDays\Pages\EditPitchDay;
use App\Filament\Admin\Resources\PitchDays\Pages\ViewPitchDay;
use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\EntriesRelationManager;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\JurorsRelationManager;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * PitchDayResource (Phase 7 contract §8.2): saving the edit form, removing an entry (its scores go with it) and
 * removing a juror (their scores on this day go with them) through PitchDayService. Nothing changes once the day is
 * closed, and never across institutions.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    $this->actingAs($this->world->admin['a']);
    Filament::setCurrentPanel('admin');
});

it('saves the edit form of a pitch day', function (): void {
    $day = $this->world->pitchDay['a'];
    $heldOn = now()->addDays(10)->toDateString();

    Livewire::test(EditPitchDay::class, ['record' => $day->uuid])
        ->fillForm([
            'title' => 'يوم العرض النهائي',
            'held_on' => $heldOn,
            'winners_count' => 5,
            'description' => 'تعرض الفرق مشاريعها أمام لجنة موسعة.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($day->refresh())
        ->title->toBe('يوم العرض النهائي')
        ->winners_count->toBe(5)
        ->description->toBe('تعرض الفرق مشاريعها أمام لجنة موسعة.')
        ->and($day->held_on->toDateString())->toBe($heldOn);
});

it('validates the edit form of a pitch day', function (): void {
    $day = $this->world->pitchDay['a'];
    $title = $day->title;

    Livewire::test(EditPitchDay::class, ['record' => $day->uuid])
        ->fillForm(['title' => '', 'winners_count' => 11])
        ->call('save')
        ->assertHasFormErrors(['title' => 'required', 'winners_count' => 'max']);

    expect($day->refresh())
        ->title->toBe($title)
        ->winners_count->toBe(3);
});

it('does not open the pitch day of another institution for editing', function (): void {
    $this->get(PitchDayResource::getUrl('edit', ['record' => $this->world->pitchDay['b']->uuid], panel: 'admin'))->assertNotFound();
});

it('removes an entry and its scores from the entries relation manager', function (): void {
    $world = $this->world;
    $entry = $world->entry['a'];
    $score = PitchScore::factory()->create(['pitch_entry_id' => $entry->id, 'juror_id' => $world->reviewer['a']->id]);

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $world->pitchDay['a'], 'pageClass' => ViewPitchDay::class])
        ->assertCanSeeTableRecords([$entry])
        ->callAction(TestAction::make('removeEntry')->table($entry))
        ->assertNotified(__('incubator.toasts.entry_removed'))
        ->assertCanNotSeeTableRecords([$entry]);

    expect(PitchEntry::query()->find($entry->id))->toBeNull()
        ->and(PitchScore::query()->find($score->id))->toBeNull();
});

it('removes a juror and only their scores of this day from the jurors relation manager', function (): void {
    $world = $this->world;
    $day = $world->pitchDay['a'];
    $juror = $world->reviewer['a'];
    $otherJuror = $world->mentor['a'];
    $day->jurors()->attach($otherJuror->id, ['created_at' => now()]);

    $jurorScore = PitchScore::factory()->create(['pitch_entry_id' => $world->entry['a']->id, 'juror_id' => $juror->id]);
    $otherScore = PitchScore::factory()->create(['pitch_entry_id' => $world->entry['a']->id, 'juror_id' => $otherJuror->id]);

    $otherDay = CurrentInstitution::instance()->runUnrestricted(fn (): PitchDay => PitchDay::factory()->forInstitution($world->a)->scoring()->create());
    $otherDay->jurors()->attach($juror->id, ['created_at' => now()]);
    $otherDayEntry = PitchEntry::factory()->create(['pitch_day_id' => $otherDay->id, 'mfi_journey_id' => $world->journey['a']->id]);
    $scoreOnOtherDay = PitchScore::factory()->create(['pitch_entry_id' => $otherDayEntry->id, 'juror_id' => $juror->id]);

    Livewire::test(JurorsRelationManager::class, ['ownerRecord' => $day, 'pageClass' => ViewPitchDay::class])
        ->assertCanSeeTableRecords([$juror, $otherJuror])
        ->callAction(TestAction::make('removeJuror')->table($juror))
        ->assertNotified(__('incubator.toasts.juror_removed'))
        ->assertCanNotSeeTableRecords([$juror]);

    expect($day->refresh()->isJuror($juror))->toBeFalse()
        ->and($day->isJuror($otherJuror))->toBeTrue()
        ->and($otherDay->refresh()->isJuror($juror))->toBeTrue()
        ->and(PitchScore::query()->find($jurorScore->id))->toBeNull()
        ->and(PitchScore::query()->find($otherScore->id))->not->toBeNull()
        ->and(PitchScore::query()->find($scoreOnOtherDay->id))->not->toBeNull();
});

it('no longer offers to remove entries or jurors once the day is closed', function (): void {
    $world = $this->world;
    $day = $world->pitchDay['a'];
    $day->forceFill(['status' => PitchDayStatus::Closed, 'closed_at' => now()])->save();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $day, 'pageClass' => ViewPitchDay::class])
        ->assertActionHidden(TestAction::make('removeEntry')->table($world->entry['a']));

    Livewire::test(JurorsRelationManager::class, ['ownerRecord' => $day, 'pageClass' => ViewPitchDay::class])
        ->assertActionHidden(TestAction::make('removeJuror')->table($world->reviewer['a']));

    expect(PitchEntry::query()->find($world->entry['a']->id))->not->toBeNull()
        ->and($day->refresh()->isJuror($world->reviewer['a']))->toBeTrue();
});
