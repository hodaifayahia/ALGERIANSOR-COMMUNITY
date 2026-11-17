<?php

declare(strict_types=1);

namespace App\Filament\Shared\Widgets;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dashboard widget of the student and teacher hubs (Phases 5-6 contract §8.3): the member's next three events they
 * registered for (or are waitlisted on) or organise, cancelled ones excluded. Shown while the `events` flag is on.
 */
class UpcomingEvents extends Widget
{
    public const int LIMIT = 3;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.events.upcoming-events-widget';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && in_array(Filament::getCurrentPanel()?->getId(), ['student', 'teacher'], true)
            && CampusParticipation::isParticipant($user, 'events');
    }

    /**
     * @return Collection<int, Event>
     */
    public function events(): Collection
    {
        $memberId = (int) Filament::auth()->id();

        return Event::query()
            ->upcoming()
            ->where('status', '!=', EventStatus::Cancelled->value)
            ->where(fn (Builder $query): Builder => $query
                ->where('organizer_id', $memberId)
                ->orWhereHas('registrations', fn (Builder $registrations): Builder => $registrations
                    ->where('user_id', $memberId)
                    ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value])))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get();
    }
}
