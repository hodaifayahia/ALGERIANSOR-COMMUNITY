<?php

declare(strict_types=1);

namespace App\Filament\Shared\Pages\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

/**
 * Events (Phases 5-6 contract §8.1): the published upcoming events of the member's institution, the member's own
 * registrations and organised events, and past events they took part in, in the student and teacher panels. Rows are
 * read through the institution scope with their seat counts; each card links to ViewEvent.
 */
class Events extends Page
{
    use CampusPage;

    public const array TABS = ['upcoming', 'mine', 'past'];

    /** Cards per tab. */
    public const int LIMIT = 30;

    protected static ?string $slug = 'events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.events.events';

    #[Url]
    public string $tab = 'upcoming';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, 'events');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.events');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.events');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'upcoming';
        }
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'upcoming';
        }
    }

    /**
     * The events of the current tab.
     *
     * @return Collection<int, Event>
     */
    public function events(): Collection
    {
        $memberId = (int) $this->getMember()->getKey();

        $query = Event::query()
            ->with('organizer')
            ->withCount(['registrations as registered_count' => fn (Builder $query): Builder => $query->where('status', RegistrationStatus::Registered->value)]);

        if ($this->tab === 'upcoming') {
            $query->published()->upcoming()->orderBy('starts_at');
        } else {
            $query->where(fn (Builder $query): Builder => $query
                ->where('organizer_id', $memberId)
                ->orWhereHas('registrations', fn (Builder $registrations): Builder => $registrations
                    ->where('user_id', $memberId)
                    ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value])));

            if ($this->tab === 'mine') {
                $query->upcoming()->orderBy('starts_at');
            } else {
                $query->where('ends_at', '<=', now())
                    ->where('status', '!=', EventStatus::Draft->value)
                    ->orderByDesc('starts_at');
            }
        }

        return $query->orderBy('id')->limit(self::LIMIT)->get();
    }

    /**
     * The member's registrations of the given events, keyed by event id.
     *
     * @param  Collection<int, Event>  $events
     * @return \Illuminate\Support\Collection<int, EventRegistration>
     */
    public function registrationsFor(Collection $events): \Illuminate\Support\Collection
    {
        return EventRegistration::query()
            ->where('user_id', $this->getMember()->getKey())
            ->whereIn('event_id', $events->modelKeys())
            ->get()
            ->keyBy('event_id');
    }
}
