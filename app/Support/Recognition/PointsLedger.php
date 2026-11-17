<?php

namespace App\Support\Recognition;

use App\Enums\BadgeMetric;
use App\Enums\LeaderboardPeriod;
use App\Enums\PointSource;
use App\Models\PointEntry;
use App\Models\User;
use App\Policies\PointEntryPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The append-only points ledger (Phase 8 contract §6, ADR P8-H). Automatic awards are idempotent (one row per member,
 * source and subject), valued from `asr.recognition.points.<source>` at award time (volunteer hours: per hour, rounded)
 * and written only while `gamification` is on; reversals delete the automatic row; manual adjustments carry a reason
 * and are audited. Badges are evaluated by the callers (observers, the adjust action) through BadgeAwarder.
 */
final class PointsLedger
{
    public const string EVENT_ADJUSTED = 'points_adjusted';

    public function award(User $user, PointSource $source, ?Model $subject = null, ?float $quantity = null): ?PointEntry
    {
        if (! $source->isAutomatic() || $subject === null || $user->institution_id === null
            || ! CampusParticipation::featureOn(PointEntryPolicy::FEATURE)) {
            return null;
        }

        $value = (int) config('asr.recognition.points.'.$source->configKey(), 0);
        $quantity = $quantity ?? 1.0;
        $points = $source === PointSource::VolunteerHours ? (int) round($quantity * $value) : $value;

        if ($value <= 0 || $points <= 0) {
            return null;
        }

        return CurrentInstitution::instance()->runUnrestricted(function () use ($user, $source, $subject, $quantity, $points): PointEntry {
            $existing = $this->automaticEntry($user, $source, $subject)->first();

            if ($existing instanceof PointEntry) {
                return $existing;
            }

            try {
                return PointEntry::query()->create([
                    'institution_id' => $user->institution_id,
                    'user_id' => $user->getKey(),
                    'source' => $source,
                    'points' => $points,
                    'quantity' => round($quantity, 2),
                    'subject_type' => $subject->getMorphClass(),
                    'subject_id' => $subject->getKey(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return $this->automaticEntry($user, $source, $subject)->firstOrFail();
            }
        });
    }

    public function revoke(User $user, PointSource $source, Model $subject): void
    {
        if (! $source->isAutomatic()) {
            return;
        }

        $this->automaticEntry($user, $source, $subject)->delete();
    }

    /**
     * A manual adjustment (positive or negative) of a member's points by an administrator, audited on the member.
     *
     * @throws RecognitionException when the reason is empty or the points are zero
     */
    public function adjust(User $actor, User $user, int $points, string $reason): PointEntry
    {
        Gate::forUser($actor)->authorize('adjust', [PointEntry::class, $user]);

        $reason = Str::limit(trim($reason), (int) config('asr.recognition.reason_max', 255), '');

        if ($reason === '') {
            throw RecognitionException::because('reason_required');
        }

        if ($points === 0) {
            throw RecognitionException::because('zero_points');
        }

        if ($user->institution_id === null) {
            throw RecognitionException::because('other_institution');
        }

        return CurrentInstitution::instance()->runUnrestricted(fn (): PointEntry => DB::transaction(function () use ($actor, $user, $points, $reason): PointEntry {
            $entry = PointEntry::query()->create([
                'institution_id' => $user->institution_id,
                'user_id' => $user->getKey(),
                'source' => PointSource::Manual,
                'points' => $points,
                'reason' => $reason,
                'awarded_by' => $actor->getKey(),
            ]);

            activity()
                ->performedOn($user)
                ->causedBy($actor)
                ->event(self::EVENT_ADJUSTED)
                ->withProperties(['points' => $points, 'reason' => $reason])
                ->log(self::EVENT_ADJUSTED);

            return $entry;
        }));
    }

    public function total(User $user, ?LeaderboardPeriod $period = null): int
    {
        return (int) $this->entriesOf($user)
            ->forPeriod($period ?? LeaderboardPeriod::AllTime)
            ->sum('points');
    }

    /**
     * The value a badge rule compares with its threshold: the total of points, approved volunteer hours, or the
     * number of entries of the metric's source.
     */
    public function metric(User $user, BadgeMetric $metric): float
    {
        $source = $metric->source();

        if ($source === null) {
            return (float) $this->total($user);
        }

        $entries = $this->entriesOf($user)->where('source', $source->value);

        return $source === PointSource::VolunteerHours
            ? (float) $entries->sum('quantity')
            : (float) $entries->count();
    }

    /**
     * @return Builder<PointEntry>
     */
    private function entriesOf(User $user): Builder
    {
        return PointEntry::withoutInstitutionScope()->where('user_id', $user->getKey());
    }

    /**
     * @return Builder<PointEntry>
     */
    private function automaticEntry(User $user, PointSource $source, Model $subject): Builder
    {
        return $this->entriesOf($user)
            ->where('source', $source->value)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey());
    }
}
