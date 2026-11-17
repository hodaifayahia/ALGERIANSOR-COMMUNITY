<?php

use App\Enums\BadgeMetric;
use App\Enums\HoursStatus;
use App\Enums\LeaderboardPeriod;
use App\Enums\PointSource;
use App\Enums\ProjectStatus;
use App\Models\Comment;
use App\Models\EventRegistration;
use App\Models\PointEntry;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\PointsLedger;
use App\Support\Recognition\RecognitionException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Outreach\Support\OutreachWorld;

/*
 * Points ledger (Phase 8 contract §6, §13 p8-recognition, ADR P8-H): observer transitions award and reverse once,
 * config values and the module flag, idempotence, manual adjustments, totals and metrics.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    Notification::fake();
});

function recognitionUnrestricted(Closure $callback): mixed
{
    return CurrentInstitution::instance()->runUnrestricted($callback);
}

function recognitionEntries(User $user, ?PointSource $source = null): int
{
    return PointEntry::withoutInstitutionScope()
        ->where('user_id', $user->getKey())
        ->when($source !== null, fn ($query) => $query->where('source', $source->value))
        ->count();
}

function recognitionRegistration(OutreachWorld $world, string $key): EventRegistration
{
    return recognitionUnrestricted(fn () => EventRegistration::query()
        ->where('event_id', $world->event[$key]->getKey())
        ->where('user_id', $world->owner[$key]->getKey())
        ->firstOrFail());
}

it('awards event points on check-in once and reverses them when the check-in is cleared', function (): void {
    $world = $this->world;
    $owner = $world->owner['a'];
    $registration = recognitionRegistration($world, 'a');

    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => null])->save());
    expect(recognitionEntries($owner))->toBe(0);

    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => now()])->save());
    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => now()->addMinute()])->save());

    $entry = PointEntry::withoutInstitutionScope()->where('user_id', $owner->getKey())->sole();
    expect($entry->source)->toBe(PointSource::EventAttended)
        ->and($entry->points)->toBe(10)
        ->and($entry->institution_id)->toBe($world->a->getKey())
        ->and($entry->subject_type)->toBe($world->event['a']->getMorphClass())
        ->and($entry->subject_id)->toBe($world->event['a']->getKey());

    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => null])->save());
    expect(recognitionEntries($owner))->toBe(0);
});

it('awards rounded points per approved hour and reverses them when un-approved', function (): void {
    $world = $this->world;
    $owner = $world->owner['b'];
    $hour = recognitionUnrestricted(fn () => VolunteerHour::factory()->create([
        'institution_id' => $world->b->getKey(),
        'initiative_id' => $world->initiative['b']->getKey(),
        'user_id' => $owner->getKey(),
        'hours' => '2.50',
    ]));

    recognitionUnrestricted(fn () => $hour->forceFill(['status' => HoursStatus::Approved])->save());

    $entry = PointEntry::withoutInstitutionScope()->where('user_id', $owner->getKey())->sole();
    expect($entry->source)->toBe(PointSource::VolunteerHours)
        ->and($entry->points)->toBe(13)
        ->and((float) $entry->quantity)->toBe(2.5)
        ->and(app(PointsLedger::class)->metric($owner, BadgeMetric::VolunteerHours))->toBe(2.5);

    recognitionUnrestricted(fn () => $hour->forceFill(['status' => HoursStatus::Rejected])->save());
    expect(recognitionEntries($owner))->toBe(0);
});

it('awards every member of a project when it is accepted and never reverses it', function (): void {
    $world = $this->world;
    $member = $world->outsider['a'];
    $project = recognitionUnrestricted(fn () => Project::factory()->forInstitution($world->a)->withTeam($world->owner['a'], [$member])->underReview()->create());

    recognitionUnrestricted(fn () => $project->forceFill(['status' => ProjectStatus::Accepted])->save());

    expect(recognitionEntries($world->owner['a'], PointSource::ProjectAccepted))->toBe(1)
        ->and(recognitionEntries($member, PointSource::ProjectAccepted))->toBe(1)
        ->and(PointEntry::withoutInstitutionScope()->where('user_id', $member->getKey())->value('points'))->toBe(50);

    recognitionUnrestricted(fn () => $project->forceFill(['status' => ProjectStatus::InProgress])->save());
    recognitionUnrestricted(fn () => $project->forceFill(['status' => ProjectStatus::Completed])->save());

    expect(recognitionEntries($member, PointSource::ProjectAccepted))->toBe(1);
});

it('follows the best answer when it is set, moved and unset', function (): void {
    $world = $this->world;
    [$first, $second] = recognitionUnrestricted(function () use ($world): array {
        $post = Post::factory()->question()->create([
            'institution_id' => $world->a->getKey(),
            'user_id' => $world->teacher['a']->getKey(),
        ]);

        return [
            Comment::factory()->create(['post_id' => $post->getKey(), 'institution_id' => $world->a->getKey(), 'user_id' => $world->owner['a']->getKey()]),
            Comment::factory()->create(['post_id' => $post->getKey(), 'institution_id' => $world->a->getKey(), 'user_id' => $world->outsider['a']->getKey()]),
        ];
    });

    recognitionUnrestricted(fn () => $first->forceFill(['best_answer_at' => now()])->save());
    expect(recognitionEntries($world->owner['a'], PointSource::BestAnswer))->toBe(1);

    // CommentService clears the previous best answer with a mass update, then marks the new one.
    recognitionUnrestricted(function () use ($first, $second): void {
        Comment::query()->whereKey($first->getKey())->update(['best_answer_at' => null]);
        $second->forceFill(['best_answer_at' => now()])->save();
    });
    expect(recognitionEntries($world->owner['a'], PointSource::BestAnswer))->toBe(0)
        ->and(recognitionEntries($world->outsider['a'], PointSource::BestAnswer))->toBe(1);

    recognitionUnrestricted(fn () => $second->forceFill(['best_answer_at' => null])->save());
    expect(recognitionEntries($world->outsider['a'], PointSource::BestAnswer))->toBe(0);
});

it('awards nothing when the configured value is zero or the module is off', function (): void {
    $world = $this->world;
    $registration = recognitionRegistration($world, 'a');

    config()->set('asr.recognition.points.event_attended', 0);
    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => now()->addHour()])->save());
    expect(recognitionEntries($world->owner['a']))->toBe(0);

    config()->set('asr.recognition.points.event_attended', 10);
    OutreachWorld::moduleOff('gamification');
    recognitionUnrestricted(fn () => $registration->forceFill(['checked_in_at' => now()->addHours(2)])->save());
    expect(recognitionEntries($world->owner['a']))->toBe(0)
        ->and(app(PointsLedger::class)->award($world->owner['a'], PointSource::EventAttended, $world->event['a']))->toBeNull();
});

it('keeps automatic awards idempotent and refuses manual sources through award', function (): void {
    $world = $this->world;
    $ledger = app(PointsLedger::class);

    $first = $ledger->award($world->owner['a'], PointSource::EventAttended, $world->event['a']);
    $second = $ledger->award($world->owner['a'], PointSource::EventAttended, $world->event['a']);

    expect($first?->getKey())->toBe($second?->getKey())
        ->and(recognitionEntries($world->owner['a']))->toBe(1)
        ->and($ledger->award($world->owner['a'], PointSource::Manual, $world->event['a']))->toBeNull()
        ->and($ledger->award($world->owner['a'], PointSource::EventAttended))->toBeNull();
});

it('records manual adjustments with a reason, audited on the member, within the institution', function (): void {
    $world = $this->world;
    $ledger = app(PointsLedger::class);

    $entry = $ledger->adjust($world->admin['a'], $world->owner['a'], -5, '  تصحيح خطأ  ');

    expect($entry->source)->toBe(PointSource::Manual)
        ->and($entry->points)->toBe(-5)
        ->and($entry->reason)->toBe('تصحيح خطأ')
        ->and($entry->awarded_by)->toBe($world->admin['a']->getKey())
        ->and($ledger->total($world->owner['a']))->toBe(-5)
        ->and(Activity::query()->where('event', 'points_adjusted')->where('subject_id', $world->owner['a']->getKey())->exists())->toBeTrue();

    $ledger->adjust($world->national, $world->owner['b'], 30, 'مساهمة وطنية');
    expect($ledger->total($world->owner['b']))->toBe(30);

    expect(fn () => $ledger->adjust($world->admin['a'], $world->owner['b'], 5, 'سبب'))->toThrow(AuthorizationException::class)
        ->and(fn () => $ledger->adjust($world->owner['a'], $world->owner['a'], 5, 'سبب'))->toThrow(AuthorizationException::class)
        ->and(fn () => $ledger->adjust($world->admin['a'], $world->owner['a'], 5, '   '))->toThrow(RecognitionException::class)
        ->and(fn () => $ledger->adjust($world->admin['a'], $world->owner['a'], 0, 'سبب'))->toThrow(RecognitionException::class);

    OutreachWorld::moduleOff('gamification');
    expect(fn () => $ledger->adjust($world->admin['a'], $world->owner['a'], 5, 'سبب'))->toThrow(AuthorizationException::class);
});

it('totals points per period and measures each badge metric', function (): void {
    $world = $this->world;
    $owner = $world->owner['a'];
    $ledger = app(PointsLedger::class);

    $ledger->award($owner, PointSource::EventAttended, $world->event['a']);
    $ledger->award($owner, PointSource::ProjectAccepted, $world->project['a']);
    $old = $ledger->adjust($world->admin['a'], $owner, 7, 'نشاط سابق');
    PointEntry::withoutInstitutionScope()->whereKey($old->getKey())->update(['created_at' => now()->subMonths(2)]);

    expect($ledger->total($owner))->toBe(67)
        ->and($ledger->total($owner, LeaderboardPeriod::Month))->toBe(60)
        ->and($ledger->metric($owner, BadgeMetric::TotalPoints))->toBe(67.0)
        ->and($ledger->metric($owner, BadgeMetric::EventsAttended))->toBe(1.0)
        ->and($ledger->metric($owner, BadgeMetric::ProjectsAccepted))->toBe(1.0)
        ->and($ledger->metric($owner, BadgeMetric::BestAnswers))->toBe(0.0);
});
