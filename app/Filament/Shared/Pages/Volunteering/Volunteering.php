<?php

namespace App\Filament\Shared\Pages\Volunteering;

use App\Enums\InitiativeStatus;
use App\Enums\VolunteerStatus;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\VolunteerHour;
use App\Support\Campus\CampusParticipation;
use App\Support\Volunteering\VolunteerHoursService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

/**
 * Volunteering (Phases 5-6 contract §8.1): open initiatives, the member's initiatives and hours, with the approved
 * total, in the student and teacher panels. Everything is read in the member's institution (scoped queries).
 */
class Volunteering extends Page
{
    use CampusPage;

    public const array TABS = ['open', 'mine', 'hours'];

    public const int LIMIT = 60;

    protected static ?string $slug = 'volunteering';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.volunteering.volunteering';

    #[Url]
    public string $tab = 'open';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, 'initiatives');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.volunteering');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.volunteering');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->updatedTab();
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'open';
        }
    }

    /**
     * @return array<string, string>
     */
    public function tabs(): array
    {
        return [
            'open' => __('volunteering.tabs.open'),
            'mine' => __('volunteering.tabs.mine'),
            'hours' => __('volunteering.tabs.hours'),
        ];
    }

    /**
     * Initiatives open for sign-up, soonest first.
     *
     * @return Collection<int, Initiative>
     */
    public function openInitiatives(): Collection
    {
        return $this->initiativeQuery()
            ->where('status', InitiativeStatus::Open->value)
            ->orderBy('starts_on')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * Initiatives the member actively volunteers in, any status but draft.
     *
     * @return Collection<int, Initiative>
     */
    public function myInitiatives(): Collection
    {
        return $this->initiativeQuery()
            ->where('status', '!=', InitiativeStatus::Draft->value)
            ->whereHas('volunteers', fn (Builder $query) => $query
                ->where('user_id', $this->getMember()->getKey())
                ->where('status', VolunteerStatus::Active->value))
            ->orderByDesc('starts_on')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, VolunteerHour>
     */
    public function myHours(): Collection
    {
        return VolunteerHour::query()
            ->with(['initiative', 'session'])
            ->where('user_id', $this->getMember()->getKey())
            ->orderByDesc('worked_on')
            ->orderByDesc('id')
            ->limit(self::LIMIT * 2)
            ->get();
    }

    /**
     * @return array{approved: float, pending: float}
     */
    public function totals(): array
    {
        $service = app(VolunteerHoursService::class);
        $member = $this->getMember();

        return ['approved' => $service->approvedTotal($member), 'pending' => $service->pendingTotal($member)];
    }

    /**
     * The ids of the initiatives the member actively volunteers in.
     *
     * @return list<int>
     */
    public function joinedIds(): array
    {
        return InitiativeVolunteer::query()
            ->where('user_id', $this->getMember()->getKey())
            ->where('status', VolunteerStatus::Active->value)
            ->pluck('initiative_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return Builder<Initiative>
     */
    private function initiativeQuery(): Builder
    {
        return Initiative::query()
            ->with(['causes', 'supervisor'])
            ->withCount('activeVolunteers');
    }
}
