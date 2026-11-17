<?php

namespace App\Filament\Shared\Widgets;

use App\Filament\Shared\Pages\Announcements\Announcements;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

/**
 * Dashboard widget of the student and teacher hubs (Phases 5-6 contract §8.3): the latest active announcements
 * targeting the member (asr.announcements.dashboard_limit), urgent first, unacknowledged ones marked, each linking to
 * the announcements page. Shown while the `announcements` module is on.
 */
class ActiveAnnouncements extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.announcements.active-announcements-widget';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && in_array(Filament::getCurrentPanel()?->getId(), ['student', 'teacher'], true)
            && CampusParticipation::isParticipant($user, 'announcements');
    }

    /**
     * @return array{items: list<array{announcement: Announcement, url: string, unread: bool, needsAck: bool}>, allUrl: string}
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();
        $panel = Filament::getCurrentPanel()?->getId();

        if (! $user instanceof User || $panel === null) {
            return ['items' => [], 'allUrl' => ''];
        }

        $items = Announcements::listQuery($user)
            ->limit((int) config('asr.announcements.dashboard_limit', 5))
            ->get()
            ->map(function (Announcement $announcement) use ($panel): array {
                $read = $announcement->reads->first();

                return [
                    'announcement' => $announcement,
                    'url' => Announcements::getUrl(['a' => $announcement->uuid], panel: $panel),
                    'unread' => $read === null,
                    'needsAck' => $announcement->requires_acknowledgement && $read?->acknowledged_at === null,
                ];
            })
            ->values()
            ->all();

        return ['items' => $items, 'allUrl' => Announcements::getUrl(panel: $panel)];
    }
}
