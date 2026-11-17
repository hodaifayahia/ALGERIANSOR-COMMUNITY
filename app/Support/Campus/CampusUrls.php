<?php

namespace App\Support\Campus;

use App\Filament\Shared\Pages\Announcements\Announcements;
use App\Filament\Shared\Pages\Events\ViewEvent;
use App\Filament\Shared\Pages\Messaging\Messages;
use App\Filament\Shared\Pages\Notifications\NotificationCenter;
use App\Filament\Shared\Pages\Volunteering\ViewInitiative;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\Announcement;
use App\Models\Conversation;
use App\Models\Event;
use App\Models\Initiative;
use App\Models\User;
use Filament\Pages\Page;
use Throwable;

/**
 * Links to the campus pages of a member's home panel (Phases 5-6 contract §6), for notifications and e-mails. Null
 * when the member's panel has no page for the target (partners; administrators for member-only pages).
 */
final class CampusUrls
{
    public function conversation(Conversation $conversation, User $user): ?string
    {
        return $this->page($user, Messages::class, ['student', 'teacher', 'admin'], ['c' => $conversation->uuid]);
    }

    public function announcement(Announcement $announcement, User $user): ?string
    {
        if ($user->homePanelId() === 'admin') {
            return $this->resource($user, AnnouncementResource::class, 'view', $announcement->uuid);
        }

        return $this->page($user, Announcements::class, ['student', 'teacher'], ['a' => $announcement->uuid]);
    }

    public function event(Event $event, User $user): ?string
    {
        return $this->page($user, ViewEvent::class, ['student', 'teacher', 'admin'], ['event' => $event->uuid]);
    }

    public function initiative(Initiative $initiative, User $user): ?string
    {
        if ($user->homePanelId() === 'admin') {
            return $this->resource($user, InitiativeResource::class, 'edit', $initiative->uuid);
        }

        return $this->page($user, ViewInitiative::class, ['student', 'teacher'], ['initiative' => $initiative->uuid]);
    }

    public function notificationCenter(User $user): string
    {
        return $this->page($user, NotificationCenter::class, ['student', 'teacher', 'admin', 'partner']) ?? url('/');
    }

    /**
     * @param  class-string<Page>  $page
     * @param  list<string>  $panels
     * @param  array<string, mixed>  $parameters
     */
    private function page(User $user, string $page, array $panels, array $parameters = []): ?string
    {
        $panel = $user->homePanelId();

        if ($panel === null || ! in_array($panel, $panels, true)) {
            return null;
        }

        try {
            return $page::getUrl($parameters, panel: $panel);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  class-string<\Filament\Resources\Resource>  $resource
     */
    private function resource(User $user, string $resource, string $name, string $uuid): ?string
    {
        try {
            return $resource::getUrl($name, ['record' => $uuid], panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }
}
