<?php

namespace App\Filament\Shared\Widgets;

use App\Filament\Shared\Pages\Volunteering\Volunteering;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use App\Support\Volunteering\VolunteerHoursService;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard widget of the student and teacher hubs (Phases 5-6 contract §8.3): the member's approved volunteer hours
 * and those pending approval, linked to the volunteering page. Shown to participants while `initiatives` is on.
 */
class VolunteerHoursStat extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 2;

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampusParticipation::isParticipant($user, 'initiatives');
    }

    protected function getHeading(): ?string
    {
        return __('volunteering.widget.heading');
    }

    protected function getStats(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $service = app(VolunteerHoursService::class);
        $url = Volunteering::getUrl(['tab' => 'hours']);

        return [
            Stat::make(__('volunteering.stats.approved'), self::format($service->approvedTotal($user)))
                ->description(__('volunteering.stats.hours_unit'))
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->url($url),
            Stat::make(__('volunteering.stats.pending'), self::format($service->pendingTotal($user)))
                ->description(__('volunteering.stats.hours_unit'))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning')
                ->url($url),
        ];
    }

    /**
     * Hours without useless decimals (2, 2.5, 2.25).
     */
    public static function format(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');
    }
}
