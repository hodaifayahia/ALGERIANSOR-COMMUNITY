<?php

use App\Enums\InitiativeStatus;
use App\Enums\VolunteerStatus;
use App\Models\Cause;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Notifications\Volunteering\VolunteerSignedUp;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Volunteering\InitiativeService;
use App\Support\Volunteering\VolunteeringException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;

/*
 * InitiativeService (Phases 5-6 contract §6, ADR P56-L): initiatives CRUD with causes and supervisor, sessions,
 * sign-up (slots, removed volunteers, supervisor), withdrawal and removal, institution isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
    $this->service = app(InitiativeService::class);
});

function volunteeringRow(Initiative $initiative, User $user): ?InitiativeVolunteer
{
    return InitiativeVolunteer::query()->where('initiative_id', $initiative->id)->where('user_id', $user->id)->first();
}

/**
 * @return array<string, mixed>
 */
function volunteeringInitiativeData(array $overrides = []): array
{
    return [
        'title' => 'تنظيف حديقة الحي',
        'description' => '<p>حملة تنظيف <script>alert(1)</script>للحديقة.</p>',
        'location' => 'غرداية',
        'starts_on' => now()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
        'slots' => 10,
        'status' => InitiativeStatus::Open->value,
        ...$overrides,
    ];
}

describe('initiatives', function (): void {
    it('lets a teacher create an initiative they supervise, with sanitised text and allowed causes', function (): void {
        $world = $this->world;
        $teacher = $world->teacher['a'];
        $shared = Cause::factory()->create(['institution_id' => null]);
        $local = CurrentInstitution::instance()->runUnrestricted(fn () => Cause::factory()->create(['institution_id' => $world->a->id]));
        $foreign = CurrentInstitution::instance()->runUnrestricted(fn () => Cause::factory()->create(['institution_id' => $world->b->id]));
        actingAs($teacher);

        $initiative = $this->service->create($teacher, volunteeringInitiativeData([
            'causes' => [$shared->id, $local->id, $foreign->id],
            'supervisor_id' => $world->openTeacher['a']->id,
        ]));

        expect($initiative->supervisor_id)->toBe($teacher->id)
            ->and($initiative->institution_id)->toBe($world->a->id)
            ->and($initiative->status)->toBe(InitiativeStatus::Open)
            ->and($initiative->description)->not->toContain('script')
            ->and($initiative->causes()->pluck('causes.id')->sort()->values()->all())->toBe(collect([$shared->id, $local->id])->sort()->values()->all());
    });

    it('lets an administrator pick an active teacher of the institution as supervisor', function (): void {
        $world = $this->world;
        actingAs($world->admin['a']);

        $initiative = $this->service->create($world->admin['a'], volunteeringInitiativeData(['supervisor_id' => $world->teacher['a']->id]));
        expect($initiative->supervisor_id)->toBe($world->teacher['a']->id);

        expect(fn () => $this->service->create($world->admin['a'], volunteeringInitiativeData(['supervisor_id' => $world->teacher['b']->id])))
            ->toThrow(ValidationException::class);

        $unsupervised = $this->service->create($world->admin['a'], volunteeringInitiativeData(['supervisor_id' => null]));
        expect($unsupervised->supervisor_id)->toBeNull();
    });

    it('validates the dates, title and slots', function (array $overrides): void {
        $teacher = $this->world->teacher['a'];
        actingAs($teacher);

        expect(fn () => $this->service->create($teacher, volunteeringInitiativeData($overrides)))->toThrow(ValidationException::class);
    })->with([
        'end before start' => [['ends_on' => now()->subDay()->toDateString()]],
        'no title' => [['title' => '  ']],
        'zero slots' => [['slots' => 0]],
        'no start' => [['starts_on' => null]],
    ]);

    it('refuses students and updates only for the supervisor or administrators of the institution', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];

        expect(fn () => $this->service->create($world->shared['a'], volunteeringInitiativeData()))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->update($world->teacher['a'], $initiative, ['title' => 'x']))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->update($world->admin['b'], $initiative, ['title' => 'x']))->toThrow(AuthorizationException::class);

        $this->service->update($world->openTeacher['a'], $initiative, ['title' => 'عنوان جديد', 'supervisor_id' => $world->teacher['a']->id]);
        expect($initiative->fresh())->title->toBe('عنوان جديد')->supervisor_id->toBe($world->openTeacher['a']->id);

        $this->service->update($world->admin['a'], $initiative, ['supervisor_id' => $world->teacher['a']->id]);
        expect($initiative->fresh()->supervisor_id)->toBe($world->teacher['a']->id);
    });

    it('soft deletes an initiative', function (): void {
        $world = $this->world;

        $this->service->delete($world->openTeacher['a'], $world->initiative['a']);

        expect(Initiative::withoutInstitutionScope()->withTrashed()->find($world->initiative['a']->id)->trashed())->toBeTrue();
    });
});

describe('sessions', function (): void {
    it('adds sessions within the initiative dates and removes them', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];
        $start = now()->addDay()->setTime(9, 0);

        $session = $this->service->addSession($world->openTeacher['a'], $initiative, [
            'title' => 'حصة الصباح',
            'starts_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->addHours(3)->toDateTimeString(),
        ]);

        expect($session->initiative_id)->toBe($initiative->id);

        expect(fn () => $this->service->addSession($world->openTeacher['a'], $initiative, [
            'starts_at' => $start->toDateTimeString(),
            'ends_at' => $start->copy()->subHour()->toDateTimeString(),
        ]))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->addSession($world->openTeacher['a'], $initiative, [
                'starts_at' => now()->addYear()->toDateTimeString(),
                'ends_at' => now()->addYear()->addHour()->toDateTimeString(),
            ]))->toThrow(ValidationException::class)
            ->and(fn () => $this->service->addSession($world->shared['a'], $initiative, [
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => $start->copy()->addHour()->toDateTimeString(),
            ]))->toThrow(AuthorizationException::class);

        $this->service->removeSession($world->openTeacher['a'], $session);
        expect(InitiativeSession::query()->find($session->id))->toBeNull();
    });
});

describe('volunteers', function (): void {
    it('signs a participant up immediately and tells the supervisor', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];

        $row = $this->service->signUp($world->alone['a'], $initiative);

        expect($row->status)->toBe(VolunteerStatus::Active);
        Notification::assertSentTo($world->openTeacher['a'], VolunteerSignedUp::class);
    });

    it('refuses sign-up when full, closed, by the supervisor, twice or from another institution', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];

        expect(fn () => $this->service->signUp($world->shared['a'], $initiative))->toThrow(VolunteeringException::class)
            ->and(fn () => $this->service->signUp($world->openTeacher['a'], $initiative))->toThrow(VolunteeringException::class)
            ->and(fn () => $this->service->signUp($world->alone['b'], $initiative))->toThrow(VolunteeringException::class);

        $initiative->update(['slots' => 1]);
        expect(fn () => $this->service->signUp($world->alone['a'], $initiative->fresh()))
            ->toThrow(VolunteeringException::class, __('volunteering.errors.full'));

        $initiative->update(['slots' => null, 'status' => InitiativeStatus::Closed]);
        expect(fn () => $this->service->signUp($world->alone['a'], $initiative->fresh()))->toThrow(VolunteeringException::class);
    });

    it('lets a volunteer withdraw and sign up again, but not after being removed', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];

        $this->service->withdraw($world->shared['a'], $initiative);
        expect(volunteeringRow($initiative, $world->shared['a'])->status)->toBe(VolunteerStatus::Withdrawn);
        expect(fn () => $this->service->withdraw($world->shared['a'], $initiative))->toThrow(VolunteeringException::class);

        $this->service->signUp($world->shared['a'], $initiative);
        expect(volunteeringRow($initiative, $world->shared['a'])->status)->toBe(VolunteerStatus::Active)
            ->and(InitiativeVolunteer::query()->where('initiative_id', $initiative->id)->count())->toBe(1);

        $this->service->removeVolunteer($world->openTeacher['a'], volunteeringRow($initiative, $world->shared['a']));
        expect(volunteeringRow($initiative, $world->shared['a']))
            ->status->toBe(VolunteerStatus::Removed)
            ->removed_by->toBe($world->openTeacher['a']->id);

        expect(fn () => $this->service->signUp($world->shared['a'], $initiative->fresh()))
            ->toThrow(VolunteeringException::class, __('volunteering.errors.removed'));
    });

    it('lets only the supervisor or administrators of the institution remove a volunteer', function (): void {
        $world = $this->world;
        $row = volunteeringRow($world->initiative['a'], $world->shared['a']);

        expect(fn () => $this->service->removeVolunteer($world->teacher['a'], $row))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->removeVolunteer($world->admin['b'], $row))->toThrow(AuthorizationException::class);

        $this->service->removeVolunteer($world->admin['a'], $row);
        expect($row->fresh()->status)->toBe(VolunteerStatus::Removed);
    });
});
