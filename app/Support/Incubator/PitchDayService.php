<?php

namespace App\Support\Incubator;

use App\Enums\MfiStage;
use App\Enums\PitchCriterion;
use App\Enums\PitchDayStatus;
use App\Enums\Role;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\User;
use App\Notifications\Incubator\JurorAssigned;
use App\Notifications\Incubator\PitchDayResults;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\RubricScorer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Pitch days (Phase 7 contract §6): jury, entries (journeys at stage ≥ pitch), scoring by jurors with the pitch rubric
 * (ADR P7-E), closing with a dense ranking by average total and the top `winners_count` winners.
 */
final class PitchDayService
{
    public const string EVENT_CLOSED = 'pitch_closed';

    public function __construct(private RubricScorer $scorer) {}

    /**
     * @throws IncubatorException
     */
    public function addJuror(User $actor, PitchDay $day, User $juror): void
    {
        Gate::forUser($actor)->authorize('manageJury', $day);

        $eligible = $juror->isActive()
            && $juror->institution_id === $day->institution_id
            && in_array($juror->primaryRole(), [Role::Teacher, Role::InstitutionAdmin, Role::Admin], true);

        if (! $eligible) {
            throw JourneyService::refusal('invalid_juror');
        }

        if ($day->isJuror($juror)) {
            return;
        }

        $day->jurors()->attach($juror->getKey(), ['created_at' => now()]);
        $day->unsetRelation('jurors');

        if (! $juror->is($actor)) {
            $juror->notify(new JurorAssigned($day, $actor));
        }
    }

    public function removeJuror(User $actor, PitchDay $day, User $juror): void
    {
        Gate::forUser($actor)->authorize('manageJury', $day);

        DB::transaction(function () use ($day, $juror): void {
            PitchScore::query()
                ->where('juror_id', $juror->getKey())
                ->whereIn('pitch_entry_id', PitchEntry::query()->select('id')->where('pitch_day_id', $day->getKey()))
                ->delete();

            $day->jurors()->detach($juror->getKey());
        });

        $day->unsetRelation('jurors');
    }

    /**
     * @throws IncubatorException
     */
    public function addEntry(User $actor, PitchDay $day, MfiJourney $journey): PitchEntry
    {
        Gate::forUser($actor)->authorize('manageEntries', $day);

        if ($journey->institution_id !== $day->institution_id || $journey->trashed() || ! $journey->stage->isAtLeast(MfiStage::Pitch)) {
            throw JourneyService::refusal('invalid_entry');
        }

        $entry = PitchEntry::query()->firstOrCreate([
            'pitch_day_id' => $day->getKey(),
            'mfi_journey_id' => $journey->getKey(),
        ]);

        if (! $entry->wasRecentlyCreated) {
            throw JourneyService::refusal('already_entered');
        }

        return $entry;
    }

    public function removeEntry(User $actor, PitchEntry $entry): void
    {
        $day = PitchDay::withoutInstitutionScope()->findOrFail($entry->pitch_day_id);

        Gate::forUser($actor)->authorize('manageEntries', $day);

        $entry->delete();
    }

    public function openScoring(User $actor, PitchDay $day): void
    {
        Gate::forUser($actor)->authorize('openScoring', $day);

        $day->update(['status' => PitchDayStatus::Scoring]);
    }

    /**
     * Saves (or replaces) the juror's scores of an entry; a juror never scores their own journey.
     *
     * @param  array<string, int>  $scores
     *
     * @throws IncubatorException
     */
    public function score(User $juror, PitchEntry $entry, array $scores, ?string $comment): PitchScore
    {
        $day = PitchDay::withoutInstitutionScope()->findOrFail($entry->pitch_day_id);

        Gate::forUser($juror)->authorize('score', $day);

        $journey = MfiJourney::withoutInstitutionScope()->withTrashed()->find($entry->mfi_journey_id);

        if ($journey === null || $journey->isOwnedBy($juror)) {
            throw JourneyService::refusal('own_journey');
        }

        try {
            $total = $this->scorer->pitchTotal($scores);
        } catch (ProjectsException) {
            throw JourneyService::refusal('invalid_scores');
        }

        $comment = trim((string) $comment);

        if (mb_strlen($comment) > 1000) {
            throw JourneyService::refusal('comment_too_long', ['max' => 1000]);
        }

        $clean = [];

        foreach (PitchCriterion::cases() as $criterion) {
            $clean[$criterion->value] = (int) $scores[$criterion->value];
        }

        return PitchScore::query()->updateOrCreate(
            ['pitch_entry_id' => $entry->getKey(), 'juror_id' => $juror->getKey()],
            ['scores' => $clean, 'total' => $total, 'comment' => $comment === '' ? null : $comment],
        );
    }

    /**
     * Averages the juror totals of each entry, ranks scored entries densely by average (ties share a rank), marks
     * winners (rank ≤ winners_count) and notifies the entrants.
     */
    public function close(User $actor, PitchDay $day): void
    {
        Gate::forUser($actor)->authorize('close', $day);

        /** @var Collection<int, PitchEntry> $entries */
        $entries = DB::transaction(function () use ($actor, $day): Collection {
            $locked = PitchDay::withoutInstitutionScope()->whereKey($day->getKey())->lockForUpdate()->first();

            if ($locked === null || $locked->status !== PitchDayStatus::Scoring) {
                throw JourneyService::refusal('not_scoring');
            }

            $entries = PitchEntry::query()
                ->where('pitch_day_id', $day->getKey())
                ->withAvg('scores', 'total')
                ->get();

            $averages = $entries
                ->mapWithKeys(fn (PitchEntry $entry): array => [
                    $entry->getKey() => $entry->getAttribute('scores_avg_total') !== null
                        ? round((float) $entry->getAttribute('scores_avg_total'), 2)
                        : null,
                ]);

            $ranks = [];
            $rank = 0;
            $previous = null;

            foreach ($averages->filter(fn (?float $average): bool => $average !== null)->sortDesc() as $id => $average) {
                if ($previous === null || $average < $previous) {
                    $rank++;
                    $previous = $average;
                }

                $ranks[$id] = $rank;
            }

            foreach ($entries as $entry) {
                $entryRank = $ranks[$entry->getKey()] ?? null;

                $entry->forceFill([
                    'average_score' => $averages[$entry->getKey()],
                    'rank' => $entryRank,
                    'is_winner' => $entryRank !== null && $entryRank <= $locked->winners_count,
                ])->save();
            }

            $day->update(['status' => PitchDayStatus::Closed, 'closed_at' => now()]);

            activity()
                ->performedOn($day)
                ->causedBy($actor)
                ->event(self::EVENT_CLOSED)
                ->withProperties(['entries' => $entries->count(), 'winners' => $entries->where('is_winner', true)->count()])
                ->log(self::EVENT_CLOSED);

            return $entries;
        });

        $students = MfiJourney::withoutInstitutionScope()
            ->with('student')
            ->whereIn('id', $entries->pluck('mfi_journey_id'))
            ->get()
            ->keyBy('id');

        foreach ($entries as $entry) {
            $student = $students->get($entry->mfi_journey_id)?->student;

            if ($student !== null && ! $student->is($actor)) {
                $student->notify(new PitchDayResults($entry, $actor));
            }
        }
    }

    /**
     * The pitch days the member sits on, scoring first, then the most recent.
     *
     * @return Builder<PitchDay>
     */
    public function juryDaysOf(User $juror): Builder
    {
        return PitchDay::query()
            ->whereHas('jurors', fn (Builder $query): Builder => $query->whereKey($juror->getKey()))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PitchDayStatus::Scoring->value])
            ->orderByDesc('held_on')
            ->orderByDesc('id');
    }
}
