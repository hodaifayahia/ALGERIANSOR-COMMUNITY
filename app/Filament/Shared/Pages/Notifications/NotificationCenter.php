<?php

namespace App\Filament\Shared\Pages\Notifications;

use App\Enums\NotificationCategory;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Notification centre (Phases 5-6 contract §8.1): the member's database notifications, 20 per page, newest first,
 * filtered by read state and category (`data.viewData.category`, ADR P56-G), in every panel and reached from the user
 * menu. Opening an item marks it read and follows its first action link. Every method re-resolves the notification
 * among the signed-in member's own notifications (never trusts the id it receives).
 */
class NotificationCenter extends Page
{
    use CampusPage;
    use WithPagination;

    public const PER_PAGE = 20;

    /**
     * Read notifications older than this many days can be cleared from the list.
     */
    public const CLEAR_AFTER_DAYS = 90;

    protected static ?string $slug = 'notifications';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.notifications.notification-center';

    /**
     * `all` or `unread`.
     */
    #[Url]
    public string $filter = 'all';

    /**
     * A NotificationCategory value, or '' for every category.
     */
    #[Url]
    public string $category = '';

    public static function canAccess(): bool
    {
        return static::campusUser() !== null;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.notifications');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.notifications');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    /**
     * Marks the notification read and follows its first action link (when it has a safe one).
     */
    public function open(string $id): void
    {
        $notification = $this->findNotification($id);

        if ($notification === null) {
            return;
        }

        $notification->markAsRead();

        $url = static::actionUrl($notification);

        if ($url !== null) {
            $this->redirect($url);
        }
    }

    public function markRead(string $id): void
    {
        $this->findNotification($id)?->markAsRead();
    }

    public function markAllReadAction(): Action
    {
        return Action::make('markAllRead')
            ->label(__('notifications.center.mark_all_read'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('gray')
            ->action(function (): void {
                $this->notificationsQuery()->reorder()->whereNull('read_at')->update(['read_at' => now()]);

                Notification::make()->success()->title(__('notifications.center.marked_all_read'))->send();
            });
    }

    public function clearOldAction(): Action
    {
        return Action::make('clearOld')
            ->label(__('notifications.center.clear_old', ['days' => self::CLEAR_AFTER_DAYS]))
            ->icon(Heroicon::OutlinedTrash)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('notifications.center.clear_old', ['days' => self::CLEAR_AFTER_DAYS]))
            ->modalDescription(__('notifications.center.clear_old_confirm', ['days' => self::CLEAR_AFTER_DAYS]))
            ->action(function (): void {
                $deleted = $this->notificationsQuery()
                    ->reorder()
                    ->whereNotNull('read_at')
                    ->where('created_at', '<', now()->subDays(self::CLEAR_AFTER_DAYS))
                    ->delete();

                $this->resetPage();

                Notification::make()->success()->title(__('notifications.center.cleared', ['count' => $deleted]))->send();
            });
    }

    /**
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function getNotifications(): LengthAwarePaginator
    {
        $category = NotificationCategory::tryFrom($this->category);

        return $this->notificationsQuery()
            ->when($this->filter === 'unread', fn (Builder $query): Builder => $query->whereNull('read_at'))
            ->when($category !== null, fn (Builder $query): Builder => $query->where('data->viewData->category', $category?->value))
            ->paginate(self::PER_PAGE);
    }

    /**
     * The first action URL stored with the notification, when it is a relative path or points to this application.
     */
    public static function actionUrl(DatabaseNotification $notification): ?string
    {
        $url = data_get($notification->data, 'actions.0.url');

        if (! is_string($url) || $url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $appHost = parse_url(url('/'), PHP_URL_HOST);

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) && parse_url($url, PHP_URL_HOST) === $appHost
            ? $url
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'notifications' => $this->getNotifications(),
            'unreadCount' => $this->notificationsQuery()->whereNull('read_at')->count(),
            'categories' => NotificationCategory::cases(),
        ];
    }

    /**
     * The signed-in member's own notifications (newest first).
     *
     * @return MorphMany<DatabaseNotification, User>
     */
    protected function notificationsQuery(): MorphMany
    {
        return $this->getMember()->notifications();
    }

    protected function findNotification(string $id): ?DatabaseNotification
    {
        $notification = $this->notificationsQuery()->whereKey($id)->first();

        return $notification instanceof DatabaseNotification ? $notification : null;
    }
}
