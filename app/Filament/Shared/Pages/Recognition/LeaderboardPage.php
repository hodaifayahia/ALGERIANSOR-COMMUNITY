<?php

namespace App\Filament\Shared\Pages\Recognition;

use App\Enums\LeaderboardPeriod;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\User;
use App\Policies\BadgePolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Recognition\Leaderboard;
use App\Support\Recognition\PointsLedger;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * The leaderboard of the member's institution (Phase 8 contract §8.1, ADR P8-J): period tabs, the top students
 * (`asr.recognition.leaderboard_size`), the viewer's row highlighted or appended; student, teacher and admin
 * (administrators; national ones pick the institution) panels while `gamification` is on. The URL parameters are
 * re-validated on every render.
 */
class LeaderboardPage extends Page
{
    use CampusPage;

    protected static ?string $slug = 'leaderboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 19;

    protected string $view = 'filament.recognition.leaderboard';

    #[Url]
    public string $period = 'all';

    #[Url]
    public ?int $institution = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null) {
            return false;
        }

        if (static::inPanel('student', 'teacher')) {
            return CampusParticipation::isParticipant($user, BadgePolicy::FEATURE);
        }

        return static::isAdminPanelMember($user) && $user->isActive() && CampusParticipation::featureOn(BadgePolicy::FEATURE);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.leaderboard');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.leaderboard');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function setPeriod(string $period): void
    {
        $this->period = (LeaderboardPeriod::tryFrom($period) ?? LeaderboardPeriod::AllTime)->value;
    }

    public function currentPeriod(): LeaderboardPeriod
    {
        return LeaderboardPeriod::tryFrom($this->period) ?? LeaderboardPeriod::AllTime;
    }

    /**
     * The institution shown: the viewer's own; a national administrator picks any (default: the primary one).
     */
    public function institutionId(): ?int
    {
        $user = static::campusUser();

        if (! $user instanceof User) {
            return null;
        }

        if ($user->canAccessAllInstitutions() && static::inPanel('admin')) {
            $options = InstitutionFields::options();

            return $this->institution !== null && array_key_exists($this->institution, $options)
                ? $this->institution
                : InstitutionFields::defaultId();
        }

        return $user->institution_id === null ? null : (int) $user->institution_id;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = static::campusUser();
        abort_unless($user instanceof User, 403);

        $period = $this->currentPeriod();
        $institutionId = $this->institutionId();
        $rows = $institutionId === null
            ? []
            : app(Leaderboard::class)->top($institutionId, $period, (int) config('asr.recognition.leaderboard_size', 20));

        $ownRow = null;

        if ($institutionId !== null && (int) $user->institution_id === $institutionId
            && ! in_array((int) $user->getKey(), array_column($rows, 'user_id'), true)) {
            $rank = app(Leaderboard::class)->rankOf($user, $period);

            if ($rank !== null) {
                $ownRow = [
                    'rank' => $rank,
                    'user_id' => (int) $user->getKey(),
                    'name' => $user->display_name,
                    'anonymous' => false,
                    'points' => app(PointsLedger::class)->total($user, $period),
                ];
            }
        }

        $isNational = $user->canAccessAllInstitutions() && static::inPanel('admin');

        return [
            'rows' => $rows,
            'ownRow' => $ownRow,
            'viewerId' => (int) $user->getKey(),
            'periods' => LeaderboardPeriod::cases(),
            'currentPeriod' => $period,
            'institutionOptions' => $isNational ? InstitutionFields::options() : [],
            'currentInstitution' => $institutionId,
            'isStudent' => $user->isStudent(),
        ];
    }
}
