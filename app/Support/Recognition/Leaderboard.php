<?php

namespace App\Support\Recognition;

use App\Enums\LeaderboardPeriod;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Models\PointEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The leaderboard of one institution (Phase 8 contract §6, ADR P8-J): active students of the institution, ranked by
 * the points they earned there during the period (ties share a rank: 1, 2, 2, 4); members with no positive total are
 * not ranked. Members whose profile is private are counted but shown anonymously (Law 18-07).
 */
final class Leaderboard
{
    /**
     * @return list<array{rank: int, user_id: int, name: string, anonymous: bool, points: int}>
     */
    public function top(int $institutionId, LeaderboardPeriod $period, int $limit): array
    {
        /** @var list<array{user_id: int, points: int}> $rows */
        $rows = $this->totals($institutionId, $period)
            ->orderByDesc('total_points')
            ->orderBy('point_entries.user_id')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (PointEntry $row): array => [
                'user_id' => (int) $row->getAttribute('user_id'),
                'points' => (int) $row->getAttribute('total_points'),
            ])
            ->all();

        $users = User::withoutInstitutionScope()
            ->with('profile')
            ->whereKey(array_column($rows, 'user_id'))
            ->get()
            ->keyBy('id');

        $ranked = [];
        $rank = 0;
        $previous = null;

        foreach ($rows as $position => $row) {
            if ($row['points'] !== $previous) {
                $rank = $position + 1;
                $previous = $row['points'];
            }

            $user = $users->get($row['user_id']);
            $anonymous = ! $user instanceof User || $user->profile?->visibility === ProfileVisibility::Private;

            $ranked[] = [
                'rank' => $rank,
                'user_id' => $row['user_id'],
                'name' => $anonymous || ! $user instanceof User ? __('recognition.leaderboard.anonymous') : $user->display_name,
                'anonymous' => $anonymous,
                'points' => $row['points'],
            ];
        }

        return $ranked;
    }

    /**
     * The member's rank in their institution, null when they are not a ranked student (no positive total).
     */
    public function rankOf(User $user, LeaderboardPeriod $period): ?int
    {
        if ($user->institution_id === null || ! $user->isStudent() || ! $user->isActive()) {
            return null;
        }

        $institutionId = (int) $user->institution_id;

        $own = (int) PointEntry::withoutInstitutionScope()
            ->forPeriod($period)
            ->where('institution_id', $institutionId)
            ->where('user_id', $user->getKey())
            ->sum('points');

        if ($own <= 0) {
            return null;
        }

        $ahead = DB::query()
            ->fromSub($this->totals($institutionId, $period)->havingRaw('SUM(point_entries.points) > ?', [$own])->toBase(), 'totals')
            ->count();

        return $ahead + 1;
    }

    /**
     * Positive totals per active student of the institution for the period.
     *
     * @return Builder<PointEntry>
     */
    private function totals(int $institutionId, LeaderboardPeriod $period): Builder
    {
        return PointEntry::withoutInstitutionScope()
            ->forPeriod($period)
            ->where('point_entries.institution_id', $institutionId)
            ->whereIn('point_entries.user_id', User::withoutInstitutionScope()
                ->active()
                ->role(Role::Student->value)
                ->where('users.institution_id', $institutionId)
                ->select('users.id'))
            ->groupBy('point_entries.user_id')
            ->havingRaw('SUM(point_entries.points) > 0')
            ->select('point_entries.user_id')
            ->selectRaw('SUM(point_entries.points) as total_points');
    }
}
