<?php

use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Enums\NotificationCategory;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Notifications\Volunteering\VolunteerHoursReviewed;
use App\Notifications\Volunteering\VolunteerHoursSubmitted;
use App\Notifications\Volunteering\VolunteerSignedUp;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Volunteering\VolunteerHoursService;
use App\Support\Volunteering\VolunteeringEraser;
use App\Support\Volunteering\VolunteeringException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * VolunteerHoursService (Phases 5-6 contract §6, ADR P56-L): logging rules (cap, future, initiative dates, session,
 * volunteers only), review (approve / reject with note / bulk, final once reviewed, never one's own), audit, totals,
 * notifications and the Law 18-07 eraser.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
    $this->hours = app(VolunteerHoursService::class);
});

/**
 * @return array<string, mixed>
 */
function volunteeringHourData(array $overrides = []): array
{
    return [
        'worked_on' => now()->toDateString(),
        'hours' => '3.5',
        'description' => 'تنظيف ممرات الواحة.',
        ...$overrides,
    ];
}

function volunteeringPendingHour(CampusWorld $world, string $key = 'a', string $hours = '2.00'): VolunteerHour
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): VolunteerHour => VolunteerHour::factory()->create([
        'initiative_id' => $world->initiative[$key]->id,
        'user_id' => $world->shared[$key]->id,
        'hours' => $hours,
    ]));
}

describe('logging', function (): void {
    it('logs pending hours of an active volunteer and tells the supervisor', function (): void {
        $world = $this->world;

        $hour = $this->hours->log($world->shared['a'], $world->initiative['a'], volunteeringHourData());

        expect($hour)
            ->status->toBe(HoursStatus::Pending)
            ->institution_id->toBe($world->a->id)
            ->and((float) $hour->hours)->toBe(3.5);
        Notification::assertSentTo($world->openTeacher['a'], VolunteerHoursSubmitted::class);
    });

    it('validates the entry', function (string $field, array $overrides): void {
        $world = $this->world;

        try {
            $this->hours->log($world->shared['a'], $world->initiative['a'], volunteeringHourData($overrides));
            $this->fail('The entry should have been refused.');
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey($field);
        }
    })->with([
        'over the cap' => ['hours', ['hours' => '12.5']],
        'zero hours' => ['hours', ['hours' => '0']],
        'future date' => ['worked_on', ['worked_on' => now()->addDay()->toDateString()]],
        'before the initiative' => ['worked_on', ['worked_on' => now()->subDays(10)->toDateString()]],
        'no description' => ['description', ['description' => ' ']],
        'too long description' => ['description', ['description' => str_repeat('أ', 1001)]],
        'session of another initiative' => ['initiative_session_id', ['initiative_session_id' => 999999]],
    ]);

    it('accepts a session of the initiative', function (): void {
        $world = $this->world;
        $session = InitiativeSession::factory()->create(['initiative_id' => $world->initiative['a']->id]);

        $hour = $this->hours->log($world->shared['a'], $world->initiative['a'], volunteeringHourData(['initiative_session_id' => $session->id]));

        expect($hour->initiative_session_id)->toBe($session->id);
    });

    it('refuses members who are not active volunteers and initiatives in draft', function (): void {
        $world = $this->world;

        expect(fn () => $this->hours->log($world->alone['a'], $world->initiative['a'], volunteeringHourData()))->toThrow(VolunteeringException::class)
            ->and(fn () => $this->hours->log($world->shared['b'], $world->initiative['a'], volunteeringHourData()))->toThrow(VolunteeringException::class);

        $world->initiative['a']->update(['status' => InitiativeStatus::Draft]);
        expect(fn () => $this->hours->log($world->shared['a'], $world->initiative['a']->fresh(), volunteeringHourData()))->toThrow(VolunteeringException::class);
    });

    it('lets the volunteer edit and delete pending entries only', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);

        $this->hours->update($world->shared['a'], $hour, ['hours' => '4']);
        expect((float) $hour->fresh()->hours)->toBe(4.0);

        expect(fn () => $this->hours->update($world->alone['a'], $hour, ['hours' => '1']))->toThrow(AuthorizationException::class);

        $this->hours->approve($world->openTeacher['a'], $hour);
        expect(fn () => $this->hours->update($world->shared['a'], $hour->fresh(), ['hours' => '1']))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->hours->delete($world->shared['a'], $hour->fresh()))->toThrow(AuthorizationException::class);

        $other = volunteeringPendingHour($world);
        $this->hours->delete($world->shared['a'], $other);
        expect(VolunteerHour::withoutInstitutionScope()->find($other->id))->toBeNull();
    });
});

describe('review', function (): void {
    it('approves, audits and tells the volunteer; approved hours are final', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);

        $this->hours->approve($world->openTeacher['a'], $hour);

        expect($hour->fresh())
            ->status->toBe(HoursStatus::Approved)
            ->reviewed_by->toBe($world->openTeacher['a']->id)
            ->reviewed_at->not->toBeNull();

        $activity = Activity::query()->where('event', VolunteerHoursService::EVENT_APPROVED)->latest('id')->first();
        expect($activity)->not->toBeNull()
            ->and($activity->subject_id)->toBe($world->initiative['a']->id)
            ->and($activity->causer_id)->toBe($world->openTeacher['a']->id)
            ->and($activity->properties['hour_uuid'])->toBe($hour->uuid);

        Notification::assertSentTo($world->shared['a'], VolunteerHoursReviewed::class);

        expect(fn () => $this->hours->reject($world->openTeacher['a'], $hour->fresh(), 'متأخر'))
            ->toThrow(VolunteeringException::class, __('volunteering.errors.not_pending'));
    });

    it('rejects with a required note', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);

        expect(fn () => $this->hours->reject($world->openTeacher['a'], $hour, '  '))->toThrow(ValidationException::class);

        $this->hours->reject($world->openTeacher['a'], $hour, 'لا توجد حصة في هذا التاريخ.');

        expect($hour->fresh())->status->toBe(HoursStatus::Rejected)->review_note->toBe('لا توجد حصة في هذا التاريخ.')
            ->and(Activity::query()->where('event', VolunteerHoursService::EVENT_REJECTED)->exists())->toBeTrue();
    });

    it('refuses reviewers who do not supervise the initiative, other institutions and one\'s own hours', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);

        expect(fn () => $this->hours->approve($world->teacher['a'], $hour))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->hours->approve($world->admin['b'], $hour))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->hours->approve($world->shared['a'], $hour))->toThrow(AuthorizationException::class);

        $this->hours->approve($world->admin['a'], $hour);
        expect($hour->fresh()->status)->toBe(HoursStatus::Approved);
    });

    it('approves many at once, skipping reviewed and foreign entries', function (): void {
        $world = $this->world;
        $first = volunteeringPendingHour($world);
        $second = volunteeringPendingHour($world);
        $reviewed = volunteeringPendingHour($world);
        $this->hours->reject($world->openTeacher['a'], $reviewed, 'خطأ');
        $foreign = volunteeringPendingHour($world, 'b');

        $count = $this->hours->approveMany($world->openTeacher['a'], [$first, $second, $reviewed->fresh(), $foreign]);

        expect($count)->toBe(2)
            ->and($first->fresh()->status)->toBe(HoursStatus::Approved)
            ->and($second->fresh()->status)->toBe(HoursStatus::Approved)
            ->and($reviewed->fresh()->status)->toBe(HoursStatus::Rejected)
            ->and(VolunteerHour::withoutInstitutionScope()->find($foreign->id)->status)->toBe(HoursStatus::Pending);
    });

    it('totals the approved and pending hours of the member in their institution', function (): void {
        $world = $this->world;
        $this->hours->approve($world->openTeacher['a'], volunteeringPendingHour($world, 'a', '2.50'));
        $this->hours->approve($world->openTeacher['a'], volunteeringPendingHour($world, 'a', '3.00'));
        volunteeringPendingHour($world, 'a', '1.00');

        expect($this->hours->approvedTotal($world->shared['a']))->toBe(5.5)
            ->and($this->hours->pendingTotal($world->shared['a']))->toBe(1.0)
            ->and($this->hours->approvedTotal($world->alone['a']))->toBe(0.0);
    });
});

describe('notifications', function (): void {
    it('are categorised as volunteering, carry the actor and target and link to the initiative', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);
        $supervisor = $world->openTeacher['a'];

        $submitted = (new VolunteerHoursSubmitted($hour, $world->initiative['a'], $world->shared['a']))->toDatabase($supervisor);
        $signedUp = (new VolunteerSignedUp($world->initiative['a'], $world->shared['a']))->toDatabase($supervisor);

        expect(VolunteerHoursSubmitted::category())->toBe(NotificationCategory::Volunteering)
            ->and($submitted['viewData'])->toMatchArray([
                'category' => 'volunteering',
                'actor_uuid' => $world->shared['a']->uuid,
                'target_uuid' => $world->initiative['a']->uuid,
            ])
            ->and($submitted['actions'][0]['url'])->toContain('/teacher/volunteering/'.$world->initiative['a']->uuid)
            ->and($signedUp['viewData']['actor_uuid'])->toBe($world->shared['a']->uuid);

        $this->hours->reject($supervisor, $hour, 'التاريخ غير صحيح');
        $reviewed = (new VolunteerHoursReviewed($hour->fresh(), $supervisor))->toDatabase($world->shared['a']);
        expect($reviewed['body'])->toContain('التاريخ غير صحيح')
            ->and($reviewed['actions'][0]['url'])->toContain('/student/volunteering/');
    });

    it('are dropped when the entry was reviewed or the volunteer left', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);
        $submitted = new VolunteerHoursSubmitted($hour, $world->initiative['a'], $world->shared['a']);

        expect($submitted->shouldSend($world->openTeacher['a'], 'database'))->toBeTrue()
            ->and($submitted->shouldSend($world->teacher['a'], 'database'))->toBeFalse();

        $this->hours->approve($world->openTeacher['a'], $hour);
        expect($submitted->shouldSend($world->openTeacher['a'], 'database'))->toBeFalse();

        $signedUp = new VolunteerSignedUp($world->initiative['a'], $world->shared['a']);
        expect($signedUp->shouldSend($world->openTeacher['a'], 'database'))->toBeTrue();
        InitiativeVolunteer::query()->where('user_id', $world->shared['a']->id)->update(['status' => 'withdrawn']);
        expect($signedUp->shouldSend($world->openTeacher['a'], 'database'))->toBeFalse();
    });
});

describe('privacy', function (): void {
    it('exports and erases the member\'s volunteer rows and hours only', function (): void {
        $world = $this->world;
        $hour = volunteeringPendingHour($world);
        $other = CurrentInstitution::instance()->runUnrestricted(fn (): VolunteerHour => VolunteerHour::factory()->create([
            'initiative_id' => $world->initiative['a']->id,
            'user_id' => $world->alone['a']->id,
        ]));
        $eraser = app(VolunteeringEraser::class);

        $export = CurrentInstitution::instance()->runUnrestricted(fn (): array => $eraser->exportMember($world->shared['a']));
        expect($export['initiatives'])->toHaveCount(1)
            ->and($export['initiatives'][0]['initiative'])->toBe($world->initiative['a']->title)
            ->and($export['hours'])->toHaveCount(1)
            ->and($export['hours'][0]['description'])->toBe($hour->description);

        CurrentInstitution::instance()->runUnrestricted(fn () => $eraser->eraseMember($world->shared['a']));

        expect(VolunteerHour::withoutInstitutionScope()->where('user_id', $world->shared['a']->id)->exists())->toBeFalse()
            ->and(InitiativeVolunteer::query()->where('user_id', $world->shared['a']->id)->exists())->toBeFalse()
            ->and(VolunteerHour::withoutInstitutionScope()->find($other->id))->not->toBeNull()
            ->and(Initiative::withoutInstitutionScope()->find($world->initiative['a']->id))->not->toBeNull();
    });

    it('keeps a supervised initiative without supervisor when the supervisor is purged', function (): void {
        $world = $this->world;
        $supervisor = $world->openTeacher['a'];

        CurrentInstitution::instance()->runUnrestricted(fn () => User::withoutInstitutionScope()->whereKey($supervisor->id)->first()->forceDelete());

        expect(Initiative::withoutInstitutionScope()->find($world->initiative['a']->id)->supervisor_id)->toBeNull();
    });
});
