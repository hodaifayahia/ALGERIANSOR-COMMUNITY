<?php

namespace App\Filament\Shared\Widgets;

use App\Enums\LeaderboardPeriod;
use App\Filament\Shared\Pages\Recognition\MyAchievements;
use App\Models\User;
use App\Models\UserBadge;
use App\Policies\BadgePolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Recognition\Leaderboard;
use App\Support\Recognition\PointsLedger;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * Dashboard widget of the student and teacher hubs (Phase 8 contract §8.1): the member's points (this month as the
 * description), rank in the institution and latest three badges, linked to MyAchievements. Shown to participants
 * while `gamification` is on.
 */
class RecognitionSummary extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 3;

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampusParticipation::isParticipant($user, BadgePolicy::FEATURE);
    }

    protected function getHeading(): ?string
    {
        return __('recognition.widget.heading');
    }

    protected function getStats(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $ledger = app(PointsLedger::class);
        $rank = app(Leaderboard::class)->rankOf($user, LeaderboardPeriod::AllTime);
        $url = MyAchievements::getUrl();

        $badges = UserBadge::query()
            ->with('badge')
            ->where('user_id', $user->getKey())
            ->orderByDesc('awarded_at')
            ->limit(3)
            ->get()
            ->map(fn (UserBadge $held): string => (string) $held->badge?->name)
            ->filter()
            ->values();

        $badgeCount = UserBadge::query()->where('user_id', $user->getKey())->count();

        return [
            Stat::make(__('recognition.widget.points'), Number::format($ledger->total($user)))
                ->description(__('recognition.widget.points_month', ['count' => Number::format($ledger->total($user, LeaderboardPeriod::Month))]))
                ->descriptionIcon(Heroicon::OutlinedSparkles)
                ->color('primary')
                ->url($url),
            Stat::make(__('recognition.widget.rank'), $rank === null ? '—' : __('recognition.widget.rank_value', ['rank' => $rank]))
                ->description($rank === null ? __('recognition.widget.not_ranked') : null)
                ->descriptionIcon(Heroicon::OutlinedChartBar)
                ->color('success')
                ->url($url),
            Stat::make(__('recognition.widget.badges'), Number::format($badgeCount))
                ->description($badges->isEmpty() ? __('recognition.widget.badges_none') : $badges->implode(' · '))
                ->descriptionIcon(Heroicon::OutlinedTrophy)
                ->color('warning')
                ->url($url),
        ];
    }
}
