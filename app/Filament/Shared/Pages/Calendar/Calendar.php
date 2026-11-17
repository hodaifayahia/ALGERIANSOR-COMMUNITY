<?php

namespace App\Filament\Shared\Pages\Calendar;

use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Support\Calendar\CalendarEntry;
use App\Support\Calendar\CalendarFeed;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Calendar (Phases 5-6 contract §8.1): month grid and list of the member's organised and registered events and
 * initiative sessions (CalendarFeed), in the student, teacher and admin panels. `?month=Y-m`, `?view=month|list`.
 * Weeks start on Saturday in Arabic, Monday otherwise.
 */
class Calendar extends Page
{
    use CampusPage;

    public const array VIEWS = ['month', 'list'];

    protected static ?string $slug = 'calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.calendar.calendar';

    #[Url]
    public string $month = '';

    /**
     * Month grid or list (?view=; $view is the page's Blade view).
     */
    #[Url(as: 'view')]
    public string $display = 'month';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! (CampusParticipation::featureOn('events') || CampusParticipation::featureOn('initiatives'))) {
            return false;
        }

        if (static::inPanel('student', 'teacher')) {
            return CampusParticipation::isParticipant($user, 'events') || CampusParticipation::isParticipant($user, 'initiatives');
        }

        return static::isAdminPanelMember($user) && $user->isActive();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::inPanel('admin') ? NavigationGroup::Activities : null;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.calendar');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.calendar');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->updatedDisplay();
        $this->updatedMonth();
    }

    public function updatedDisplay(): void
    {
        if (! in_array($this->display, self::VIEWS, true)) {
            $this->display = 'month';
        }
    }

    public function updatedMonth(): void
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            $this->month = now()->format('Y-m');
        }
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->addMonth()->format('Y-m');
    }

    public function currentMonth(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function monthStart(): CarbonImmutable
    {
        $this->updatedMonth();

        return CarbonImmutable::createFromFormat('!Y-m', $this->month) ?: CarbonImmutable::today()->startOfMonth();
    }

    public function monthLabel(): string
    {
        return $this->monthStart()->locale(app()->getLocale())->translatedFormat('F Y');
    }

    public function weekStartsAt(): int
    {
        return app()->getLocale() === 'ar' ? CarbonInterface::SATURDAY : CarbonInterface::MONDAY;
    }

    /**
     * The weekday names of the grid header, in display order.
     *
     * @return list<array{short: string, long: string}>
     */
    public function weekdays(): array
    {
        $day = $this->monthStart()->startOfWeek($this->weekStartsAt())->locale(app()->getLocale());
        $names = [];

        for ($i = 0; $i < 7; $i++) {
            $names[] = ['short' => $day->addDays($i)->isoFormat('ddd'), 'long' => $day->addDays($i)->isoFormat('dddd')];
        }

        return $names;
    }

    /**
     * The weeks of the month grid: each day with its entries (an entry spanning several days shows on each).
     *
     * @return list<list<array{date: CarbonImmutable, inMonth: bool, isToday: bool, entries: Collection<int, CalendarEntry>}>>
     */
    public function weeks(): array
    {
        $monthStart = $this->monthStart();
        $weekStart = $this->weekStartsAt();
        $gridStart = $monthStart->startOfWeek($weekStart);
        $gridEnd = $monthStart->endOfMonth()->endOfWeek(($weekStart + 6) % 7)->startOfDay();
        $entries = $this->entries($gridStart, $gridEnd->addDay());

        $weeks = [];
        $week = [];

        for ($day = $gridStart; $day->lessThanOrEqualTo($gridEnd); $day = $day->addDay()) {
            $next = $day->addDay();
            $week[] = [
                'date' => $day,
                'inMonth' => $day->month === $monthStart->month,
                'isToday' => $day->isToday(),
                'entries' => $entries->filter(fn (CalendarEntry $entry): bool => $entry->startsAt->lessThan($next) && $entry->endsAt->greaterThan($day))->values(),
            ];

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return $weeks;
    }

    /**
     * The month's entries grouped by their first day (Y-m-d).
     *
     * @return Collection<string, Collection<int, CalendarEntry>>
     */
    public function days(): Collection
    {
        $monthStart = $this->monthStart();

        return $this->entries($monthStart, $monthStart->addMonth())
            ->groupBy(fn (CalendarEntry $entry): string => $entry->startsAt->toDateString());
    }

    /**
     * @return Collection<int, CalendarEntry>
     */
    private function entries(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return app(CalendarFeed::class)->entriesFor($this->getMember(), $from, $to);
    }
}
