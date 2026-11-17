<?php

use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Enums\VolunteerStatus;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Filament\Shared\Resources\Initiatives\Pages\CreateInitiative;
use App\Filament\Shared\Resources\Initiatives\Pages\EditInitiative;
use App\Filament\Shared\Resources\Initiatives\Pages\ListInitiatives;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\HoursRelationManager;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\SessionsRelationManager;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\VolunteersRelationManager;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * InitiativeResource (Phases 5-6 contract §8.2) in /admin and /teacher: scoping, create / edit through
 * InitiativeService, and the sessions, volunteers and hours relation managers.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

function volunteeringSignIn(string $panel, User $user): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

function volunteeringHourOf(CampusWorld $world, string $key = 'a'): VolunteerHour
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): VolunteerHour => VolunteerHour::factory()->create([
        'initiative_id' => $world->initiative[$key]->id,
        'user_id' => $world->shared[$key]->id,
    ]));
}

describe('list and access', function (): void {
    it('lists the institution\'s initiatives to its administrator and only their own to a teacher', function (): void {
        $world = $this->world;
        $own = Initiative::factory()->supervisedBy($world->teacher['a'])->create();

        volunteeringSignIn('admin', $world->admin['a']);
        Livewire::test(ListInitiatives::class)
            ->assertCanSeeTableRecords([$world->initiative['a'], $own])
            ->assertCanNotSeeTableRecords([$world->initiative['b']]);

        volunteeringSignIn('teacher', $world->teacher['a']);
        Livewire::test(ListInitiatives::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$world->initiative['a'], $world->initiative['b']]);
    });

    it('opens the pages in both panels and keeps students out', function (): void {
        $world = $this->world;

        actingAs($world->openTeacher['a']);
        get(InitiativeResource::getUrl('index', panel: 'teacher'))->assertOk();
        get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['a']], panel: 'teacher'))->assertOk();

        actingAs($world->teacher['a']);
        get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['a']], panel: 'teacher'))->assertNotFound();

        actingAs($world->admin['a']);
        get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['a']], panel: 'admin'))->assertOk();
        get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['b']], panel: 'admin'))->assertNotFound();

        actingAs($world->shared['a']);
        expect(get(InitiativeResource::getUrl('index', panel: 'admin'))->status())->toBeIn([302, 403]);
    });
});

describe('forms', function (): void {
    it('lets a teacher create an initiative they supervise', function (): void {
        volunteeringSignIn('teacher', $this->world->teacher['a']);

        Livewire::test(CreateInitiative::class)
            ->assertFormFieldHidden('supervisor_id')
            ->fillForm([
                'title' => 'مبادرة القراءة للأطفال',
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->addWeeks(2)->toDateString(),
                'slots' => 8,
                'status' => InitiativeStatus::Open->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Initiative::query()->where('title', 'مبادرة القراءة للأطفال')->sole())
            ->supervisor_id->toBe($this->world->teacher['a']->id)
            ->slots->toBe(8);
    });

    it('lets an administrator create and edit with a supervisor, and validates the dates', function (): void {
        $world = $this->world;
        volunteeringSignIn('admin', $world->admin['a']);

        Livewire::test(CreateInitiative::class)
            ->fillForm([
                'title' => 'حملة التبرع بالدم',
                'starts_on' => now()->toDateString(),
                'ends_on' => now()->subDay()->toDateString(),
                'status' => InitiativeStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['ends_on']);

        Livewire::test(CreateInitiative::class)
            ->fillForm([
                'title' => 'حملة التبرع بالدم',
                'starts_on' => now()->toDateString(),
                'status' => InitiativeStatus::Draft->value,
                'supervisor_id' => $world->teacher['a']->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $initiative = Initiative::query()->where('title', 'حملة التبرع بالدم')->sole();
        expect($initiative->supervisor_id)->toBe($world->teacher['a']->id);

        Livewire::test(EditInitiative::class, ['record' => $initiative->getRouteKey()])
            ->fillForm(['status' => InitiativeStatus::Open->value, 'supervisor_id' => $world->openTeacher['a']->id])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($initiative->fresh())
            ->status->toBe(InitiativeStatus::Open)
            ->supervisor_id->toBe($world->openTeacher['a']->id);
    });
});

describe('relation managers', function (): void {
    it('adds and removes sessions', function (): void {
        $world = $this->world;
        volunteeringSignIn('teacher', $world->openTeacher['a']);
        $start = now()->addDays(2)->setTime(9, 0);

        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class])
            ->callAction(TestAction::make('addSession')->table(), data: [
                'title' => 'حصة الغرس',
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => $start->copy()->addHours(2)->toDateTimeString(),
            ])
            ->assertHasNoFormErrors()
            ->assertNotified(__('volunteering.resource.sessions.added'));

        $session = $world->initiative['a']->sessions()->sole();

        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class])
            ->callAction(TestAction::make('removeSession')->table($session))
            ->assertNotified(__('volunteering.resource.sessions.removed'));

        expect($world->initiative['a']->sessions()->count())->toBe(0);
    });

    it('removes an active volunteer', function (): void {
        $world = $this->world;
        volunteeringSignIn('teacher', $world->openTeacher['a']);
        $row = InitiativeVolunteer::query()->where('initiative_id', $world->initiative['a']->id)->sole();

        Livewire::test(VolunteersRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class])
            ->assertCanSeeTableRecords([$row])
            ->callAction(TestAction::make('removeVolunteer')->table($row))
            ->assertNotified(__('volunteering.resource.volunteers.removed'));

        expect($row->fresh()->status)->toBe(VolunteerStatus::Removed);
    });

    it('approves, rejects with a note and approves in bulk', function (): void {
        $world = $this->world;
        volunteeringSignIn('teacher', $world->openTeacher['a']);
        [$first, $second, $third, $fourth] = [volunteeringHourOf($world), volunteeringHourOf($world), volunteeringHourOf($world), volunteeringHourOf($world)];
        $hours = fn () => Livewire::test(HoursRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class]);

        $hours()->callAction(TestAction::make('approve')->table($first))
            ->assertNotified(__('volunteering.resource.hours.approved'));

        $hours()->callAction(TestAction::make('reject')->table($second), data: ['review_note' => null])
            ->assertHasFormErrors(['review_note']);

        $hours()->callAction(TestAction::make('reject')->table($second), data: ['review_note' => 'لم تحضر هذه الحصة.'])
            ->assertNotified(__('volunteering.resource.hours.rejected'));

        $hours()->assertActionHidden(TestAction::make('approve')->table($first->fresh()))
            ->selectTableRecords([$third->id, $fourth->id, $first->id])
            ->callAction(TestAction::make('approveSelected')->table()->bulk())
            ->assertNotified(__('volunteering.resource.hours.approved_many', ['count' => 2]));

        expect($first->fresh()->status)->toBe(HoursStatus::Approved)
            ->and($second->fresh())->status->toBe(HoursStatus::Rejected)->review_note->toBe('لم تحضر هذه الحصة.')
            ->and($third->fresh()->status)->toBe(HoursStatus::Approved)
            ->and($fourth->fresh()->status)->toBe(HoursStatus::Approved);
    });

    it('hides the review actions from a teacher who does not supervise the initiative', function (): void {
        $world = $this->world;
        $hour = volunteeringHourOf($world);
        volunteeringSignIn('admin', $world->admin['a']);

        Livewire::test(HoursRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class])
            ->assertActionVisible(TestAction::make('approve')->table($hour));

        volunteeringSignIn('teacher', $world->teacher['a']);
        Livewire::test(HoursRelationManager::class, ['ownerRecord' => $world->initiative['a'], 'pageClass' => EditInitiative::class])
            ->assertActionHidden(TestAction::make('approve')->table($hour));
    });
});
