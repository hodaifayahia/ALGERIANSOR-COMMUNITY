<?php

use App\Enums\MfiStage;
use App\Enums\PitchCriterion;
use App\Enums\PitchDayStatus;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\User;
use App\Notifications\Incubator\JurorAssigned;
use App\Notifications\Incubator\PitchDayResults;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\PitchDayService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * PitchDayService (Phase 7 contract §6, §13 p7-mfi): jury, entries at stage ≥ pitch, opening rules, juror scoring
 * (upsert, own journey refused), closing with a dense ranking, winners and the results notification.
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
    $this->service = app(PitchDayService::class);
    Notification::fake();
});

/**
 * @return array<string, int>
 */
function pitchScores(int $score): array
{
    return array_fill_keys(array_map(fn (PitchCriterion $criterion): string => $criterion->value, PitchCriterion::cases()), $score);
}

function pitchJourneyAt(User $student, MfiStage $stage): MfiJourney
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): MfiJourney => MfiJourney::factory()->forStudent($student)->atStage($stage)->create());
}

function draftPitchDay(ProjectWorld $world, string $key = 'a'): PitchDay
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): PitchDay => PitchDay::factory()->forInstitution($world->{$key})->create(['winners_count' => 2]));
}

it('adds eligible jurors of the institution and notifies them', function (): void {
    $world = $this->world;
    $day = draftPitchDay($world);

    $this->service->addJuror($world->admin['a'], $day, $world->mentor['a']);
    $this->service->addJuror($world->admin['a'], $day, $world->mentor['a']);

    expect($day->jurors()->count())->toBe(1);
    Notification::assertSentToTimes($world->mentor['a'], JurorAssigned::class, 1);

    expect(fn () => $this->service->addJuror($world->admin['a'], $day, $world->lead['a']))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->addJuror($world->admin['a'], $day, $world->mentor['b']))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->addJuror($world->admin['b'], $day, $world->mentor['a']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->addJuror($world->mentor['a'], $day, $world->reviewer['a']))->toThrow(AuthorizationException::class);
});

it('removes a juror with their scores', function (): void {
    $world = $this->world;
    $day = $world->pitchDay['a'];
    $this->service->score($world->reviewer['a'], $world->entry['a'], pitchScores(4), null);

    $this->service->removeJuror($world->admin['a'], $day, $world->reviewer['a']);

    expect($day->jurors()->count())->toBe(0)
        ->and(PitchScore::query()->where('juror_id', $world->reviewer['a']->id)->count())->toBe(0);
});

it('enters journeys of the institution at stage pitch or later only', function (): void {
    $world = $this->world;
    $day = draftPitchDay($world);

    $entry = $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($world->outsider['a'], MfiStage::Pitch));
    expect($entry->pitch_day_id)->toBe($day->id);

    expect(fn () => $this->service->addEntry($world->admin['a'], $day, $world->journey['a']))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($world->outsider['b'], MfiStage::Launch)))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->addEntry($world->admin['a'], $day, $entry->journey))->toThrow(IncubatorException::class);

    $this->service->removeEntry($world->admin['a'], $entry);
    expect(PitchEntry::query()->whereKey($entry->id)->exists())->toBeFalse();
});

it('opens scoring only with a juror and an entry', function (): void {
    $world = $this->world;
    $day = draftPitchDay($world);

    expect(fn () => $this->service->openScoring($world->admin['a'], $day))->toThrow(AuthorizationException::class);

    $this->service->addJuror($world->admin['a'], $day, $world->mentor['a']);
    $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($world->outsider['a'], MfiStage::Pitch));
    $this->service->openScoring($world->admin['a'], $day->fresh());

    expect($day->fresh()->status)->toBe(PitchDayStatus::Scoring);
});

it('upserts a juror score and refuses non-jurors, invalid scores and the juror’s own journey', function (): void {
    $world = $this->world;
    $entry = $world->entry['a'];

    $first = $this->service->score($world->reviewer['a'], $entry, pitchScores(3), 'عرض جيد');
    $second = $this->service->score($world->reviewer['a'], $entry, pitchScores(5), null);

    expect($second->id)->toBe($first->id)
        ->and((float) $second->fresh()->total)->toBe(100.0)
        ->and($second->fresh()->comment)->toBeNull();

    expect(fn () => $this->service->score($world->mentor['a'], $entry, pitchScores(3), null))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->score($world->reviewer['a'], $entry, ['problem' => 6], null))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->score($world->reviewer['b'], $entry, pitchScores(3), null))->toThrow(AuthorizationException::class);

    $ownJourney = CurrentInstitution::instance()->runUnrestricted(fn (): MfiJourney => MfiJourney::factory()->forStudent($world->reviewer['a'])->atStage(MfiStage::Pitch)->create());
    $own = PitchEntry::factory()->create(['pitch_day_id' => $world->pitchDay['a']->id, 'mfi_journey_id' => $ownJourney->id]);

    expect(fn () => $this->service->score($world->reviewer['a'], $own, pitchScores(5), null))->toThrow(IncubatorException::class);
});

it('closes with a dense ranking, ties sharing a rank, winners and results to entrants', function (): void {
    $world = $this->world;
    $day = draftPitchDay($world);
    $this->service->addJuror($world->admin['a'], $day, $world->mentor['a']);
    $this->service->addJuror($world->admin['a'], $day, $world->reviewer['a']);

    $students = [$world->outsider['a'], $world->member['a'], User::factory()->forInstitution($world->a)->student()->create(), User::factory()->forInstitution($world->a)->student()->create()];
    $entries = array_map(fn (User $student): PitchEntry => $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($student, MfiStage::Pitch)), $students);
    $this->service->openScoring($world->admin['a'], $day->fresh());

    $day = $day->fresh();
    $this->service->score($world->mentor['a'], $entries[0], pitchScores(5), null);
    $this->service->score($world->reviewer['a'], $entries[0], pitchScores(3), null);
    $this->service->score($world->mentor['a'], $entries[1], pitchScores(4), null);
    $this->service->score($world->mentor['a'], $entries[2], pitchScores(3), null);

    expect(fn () => $this->service->close($world->mentor['a'], $day))->toThrow(AuthorizationException::class);

    $this->service->close($world->admin['a'], $day);

    $ranked = collect($entries)->map->fresh();
    expect($ranked->pluck('rank')->all())->toBe([1, 1, 2, null])
        ->and($ranked->pluck('is_winner')->all())->toBe([true, true, true, false])
        ->and((float) $ranked[0]->average_score)->toBe(80.0)
        ->and($day->fresh()->status)->toBe(PitchDayStatus::Closed)
        ->and($day->fresh()->closed_at)->not->toBeNull();

    foreach ($students as $student) {
        Notification::assertSentTo($student, PitchDayResults::class);
    }

    expect(Activity::query()->where('subject_id', $day->id)->where('event', PitchDayService::EVENT_CLOSED)->exists())->toBeTrue()
        ->and(fn () => $this->service->close($world->admin['a'], $day->fresh()))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->addJuror($world->admin['a'], $day->fresh(), $world->admin['a']))->toThrow(AuthorizationException::class);
});

it('marks only ranks within winners_count as winners', function (): void {
    $world = $this->world;
    $day = draftPitchDay($world);
    $day->update(['winners_count' => 1]);
    $this->service->addJuror($world->admin['a'], $day, $world->mentor['a']);
    $a = $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($world->outsider['a'], MfiStage::Pitch));
    $b = $this->service->addEntry($world->admin['a'], $day, pitchJourneyAt($world->member['a'], MfiStage::Pitch));
    $this->service->openScoring($world->admin['a'], $day->fresh());
    $this->service->score($world->mentor['a'], $a, pitchScores(4), null);
    $this->service->score($world->mentor['a'], $b, pitchScores(2), null);

    $this->service->close($world->admin['a'], $day->fresh());

    expect($a->fresh()->is_winner)->toBeTrue()->and($b->fresh()->is_winner)->toBeFalse()->and($b->fresh()->rank)->toBe(2);
});

it('lists the jury days of a member, scoring first', function (): void {
    $world = $this->world;

    expect($this->service->juryDaysOf($world->reviewer['a'])->pluck('id')->all())->toBe([$world->pitchDay['a']->id])
        ->and($this->service->juryDaysOf($world->mentor['a'])->count())->toBe(0);
});
