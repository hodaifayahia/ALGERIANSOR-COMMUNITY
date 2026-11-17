<?php

namespace App\Support\Recognition;

use App\Enums\BadgeMetric;
use App\Models\Badge;
use App\Models\User;
use App\Models\UserBadge;
use App\Notifications\Recognition\BadgeEarned;
use App\Policies\BadgePolicy;
use App\Support\Campus\CampusParticipation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Badge awards (Phase 8 contract §6, ADR P8-I). Threshold rules are evaluated after each ledger write: a badge is
 * awarded once (unique member + badge) and never revoked automatically. Administrators award and revoke manually with
 * a reason (activity log on the member). The holder is notified (BadgeEarned) after commit.
 */
final class BadgeAwarder
{
    public const string EVENT_AWARDED = 'badge_awarded';

    public const string EVENT_REVOKED = 'badge_revoked';

    public function __construct(private readonly PointsLedger $ledger) {}

    /**
     * Awards every active rule badge whose threshold the member reached; `$notify` false for the demo seeder.
     *
     * @return list<Badge> newly awarded
     */
    public function evaluate(User $user, bool $notify = true): array
    {
        if (! CampusParticipation::featureOn(BadgePolicy::FEATURE)) {
            return [];
        }

        $candidates = Badge::query()
            ->active()
            ->automatic()
            ->whereNotIn('id', UserBadge::query()->where('user_id', $user->getKey())->select('badge_id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        /** @var array<string, float> $values */
        $values = [];
        $awarded = [];

        foreach ($candidates as $badge) {
            $metric = $badge->metric;

            if (! $metric instanceof BadgeMetric) {
                continue;
            }

            $values[$metric->value] ??= $this->ledger->metric($user, $metric);

            if ($values[$metric->value] < (float) $badge->threshold) {
                continue;
            }

            if ($this->attach($badge, $user, null, null)) {
                $awarded[] = $badge;

                if ($notify) {
                    $user->notify(new BadgeEarned($badge));
                }
            }
        }

        return $awarded;
    }

    /**
     * @throws RecognitionException when the reason is empty or the member already holds the badge
     */
    public function award(User $actor, Badge $badge, User $user, string $reason): void
    {
        Gate::forUser($actor)->authorize('award', [$badge, $user]);

        $reason = $this->reason($reason);

        DB::transaction(function () use ($actor, $badge, $user, $reason): void {
            if (! $this->attach($badge, $user, $actor, $reason)) {
                throw RecognitionException::because('already_awarded');
            }

            $this->log($actor, $badge, $user, self::EVENT_AWARDED, $reason);

            $user->notify(new BadgeEarned($badge));
        });
    }

    /**
     * @throws RecognitionException when the reason is empty or the member does not hold the badge
     */
    public function revoke(User $actor, Badge $badge, User $user, string $reason): void
    {
        Gate::forUser($actor)->authorize('revoke', [$badge, $user]);

        $reason = $this->reason($reason);

        DB::transaction(function () use ($actor, $badge, $user, $reason): void {
            $deleted = UserBadge::query()
                ->where('badge_id', $badge->getKey())
                ->where('user_id', $user->getKey())
                ->delete();

            if ($deleted === 0) {
                throw RecognitionException::because('not_awarded');
            }

            $this->log($actor, $badge, $user, self::EVENT_REVOKED, $reason);
        });
    }

    /**
     * Whether the badge was attached now (false when the member already held it).
     */
    private function attach(Badge $badge, User $user, ?User $actor, ?string $reason): bool
    {
        $query = UserBadge::query()->where('badge_id', $badge->getKey())->where('user_id', $user->getKey());

        if ($query->exists()) {
            return false;
        }

        try {
            UserBadge::query()->create([
                'badge_id' => $badge->getKey(),
                'user_id' => $user->getKey(),
                'awarded_at' => now(),
                'awarded_by' => $actor?->getKey(),
                'reason' => $reason,
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    private function reason(string $reason): string
    {
        $reason = Str::limit(trim($reason), (int) config('asr.recognition.reason_max', 255), '');

        if ($reason === '') {
            throw RecognitionException::because('reason_required');
        }

        return $reason;
    }

    private function log(User $actor, Badge $badge, User $user, string $event, string $reason): void
    {
        activity()
            ->performedOn($user)
            ->causedBy($actor)
            ->event($event)
            ->withProperties(['badge' => $badge->key, 'reason' => $reason])
            ->log($event);
    }
}
