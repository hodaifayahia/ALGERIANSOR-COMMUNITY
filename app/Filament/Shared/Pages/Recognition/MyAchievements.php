<?php

namespace App\Filament\Shared\Pages\Recognition;

use App\Enums\BadgeMetric;
use App\Enums\LeaderboardPeriod;
use App\Enums\PointSource;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Badge;
use App\Models\Comment;
use App\Models\Event;
use App\Models\PointEntry;
use App\Models\Project;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\VolunteerHour;
use App\Policies\BadgePolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Recognition\Leaderboard;
use App\Support\Recognition\PointsLedger;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The member's achievements (Phase 8 contract §8.1, ADR P8-H/I): points (all time, this month), rank, badges earned and
 * locked rule badges with their progress, the latest 50 ledger rows; student and teacher panels while `gamification`
 * is on. Read-only: everything is computed for the signed-in member.
 */
class MyAchievements extends Page
{
    use CampusPage;

    public const int LEDGER_SIZE = 50;

    protected static ?string $slug = 'achievements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 18;

    protected string $view = 'filament.recognition.my-achievements';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, BadgePolicy::FEATURE);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_achievements');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_achievements');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = static::campusUser();
        abort_unless($user instanceof User, 403);

        $ledger = app(PointsLedger::class);

        $earned = UserBadge::query()
            ->with('badge')
            ->where('user_id', $user->getKey())
            ->orderByDesc('awarded_at')
            ->get()
            ->filter(fn (UserBadge $held): bool => $held->badge !== null && ! $held->badge->trashed())
            ->values();

        $values = [];
        $locked = Badge::query()
            ->active()
            ->automatic()
            ->whereNotIn('id', $earned->pluck('badge_id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Badge $badge) use ($ledger, $user, &$values): array {
                $metric = $badge->metric ?? BadgeMetric::TotalPoints;
                $values[$metric->value] ??= $ledger->metric($user, $metric);
                $threshold = max(1, (int) $badge->threshold);

                return [
                    'badge' => $badge,
                    'value' => min($values[$metric->value], (float) $threshold),
                    'threshold' => $threshold,
                    'percent' => (int) min(100, floor($values[$metric->value] / $threshold * 100)),
                ];
            });

        $entries = PointEntry::withoutInstitutionScope()
            ->where('user_id', $user->getKey())
            ->with(['subject' => fn (MorphTo $morph) => $morph->morphWith([VolunteerHour::class => ['initiative']])])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::LEDGER_SIZE)
            ->get()
            ->map(fn (PointEntry $entry): array => [
                'label' => self::describe($entry),
                'points' => $entry->points,
                'date' => $entry->created_at,
            ]);

        return [
            'pointsAll' => $ledger->total($user),
            'pointsMonth' => $ledger->total($user, LeaderboardPeriod::Month),
            'rank' => app(Leaderboard::class)->rankOf($user, LeaderboardPeriod::AllTime),
            'earned' => $earned,
            'locked' => $locked,
            'entries' => $entries,
        ];
    }

    /**
     * The ledger row as the member reads it: the source and what it was earned for (or the adjustment's reason).
     */
    public static function describe(PointEntry $entry): string
    {
        $subject = $entry->subject;

        $title = match (true) {
            $subject instanceof Event, $subject instanceof Project => $subject->title,
            $subject instanceof VolunteerHour => $subject->initiative?->title,
            default => null,
        };

        if ($entry->source === PointSource::Manual) {
            return __('recognition.sources.manual', ['reason' => (string) $entry->reason]);
        }

        if ($subject instanceof Comment || $entry->source === PointSource::BestAnswer) {
            return __('recognition.sources.best_answer');
        }

        return $title === null
            ? $entry->source->getLabel()
            : __('recognition.sources.'.$entry->source->value, ['subject' => $title]);
    }
}
