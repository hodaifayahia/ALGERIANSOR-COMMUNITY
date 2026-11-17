<?php

namespace App\Support\Recognition;

use App\Models\PointEntry;
use App\Models\User;
use App\Models\UserBadge;

/**
 * Recognition data of a member for the account purge and the personal-data export (Phase 8 contract §10): deletes the
 * point entries and held badges; exports the total, the number of entries per source and the badges held.
 */
final class RecognitionEraser
{
    public function __construct(private readonly PointsLedger $ledger) {}

    public function erase(User $user): void
    {
        PointEntry::withoutInstitutionScope()->where('user_id', $user->getKey())->delete();
        UserBadge::query()->where('user_id', $user->getKey())->delete();
    }

    /**
     * @return array{total_points: int, entries_by_source: array<string, int>, badges: list<array{name: string, awarded_at: string|null}>}
     */
    public function export(User $user): array
    {
        /** @var array<string, int> $bySource */
        $bySource = PointEntry::withoutInstitutionScope()
            ->where('user_id', $user->getKey())
            ->selectRaw('source, COUNT(*) as entries')
            ->groupBy('source')
            ->pluck('entries', 'source')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $badges = UserBadge::query()
            ->with('badge')
            ->where('user_id', $user->getKey())
            ->orderBy('awarded_at')
            ->get()
            ->map(fn (UserBadge $held): array => [
                'name' => (string) $held->badge?->name,
                'awarded_at' => $held->awarded_at->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'total_points' => $this->ledger->total($user),
            'entries_by_source' => $bySource,
            'badges' => $badges,
        ];
    }
}
