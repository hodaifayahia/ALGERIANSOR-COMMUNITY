<?php

namespace App\Filament\Shared\Pages\Announcements;

use App\Enums\AnnouncementPriority;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use App\Support\Announcements\AnnouncementService;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * Announcements (Phases 5-6 contract §8.1): the active announcements targeting the member, urgent first then newest,
 * in the student and teacher panels. `?a=` holds the open announcement's UUID; opening one records the read, and
 * «اطّلعت عليه» records the acknowledgement when the announcement asks for it. Every action re-resolves the
 * announcement among those targeting the member.
 */
class Announcements extends Page
{
    use CampusPage;

    /**
     * Most announcements listed at once.
     */
    private const int LIST_LIMIT = 50;

    protected static ?string $slug = 'announcements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.announcements.announcements';

    #[Url]
    public string $a = '';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, 'announcements');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.announcements');
    }

    /**
     * Announcements waiting for the member's acknowledgement.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = static::campusUser();

        if ($user === null || ! static::canAccess()) {
            return null;
        }

        $count = static::unacknowledgedQuery($user)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('announcements.badge_tooltip');
    }

    /**
     * Active announcements targeting the member that ask for an acknowledgement not given yet.
     *
     * @return Builder<Announcement>
     */
    public static function unacknowledgedQuery(User $user): Builder
    {
        return app(AnnouncementTargeting::class)->visibleTo($user)
            ->where('announcements.requires_acknowledgement', true)
            ->whereNotIn('announcements.id', AnnouncementRead::query()
                ->select('announcement_id')
                ->where('user_id', $user->getKey())
                ->whereNotNull('acknowledged_at'));
    }

    /**
     * Active announcements targeting the member, urgent first then newest, with the member's read and attachments.
     *
     * @return Builder<Announcement>
     */
    public static function listQuery(User $user): Builder
    {
        return app(AnnouncementTargeting::class)->visibleTo($user)
            ->with([
                'reads' => fn ($query) => $query->where('user_id', $user->getKey()),
                'media',
            ])
            ->orderByRaw('case when announcements.priority = ? then 0 when announcements.priority = ? then 1 else 2 end', [AnnouncementPriority::Urgent->value, AnnouncementPriority::Important->value])
            ->orderByRaw('coalesce(announcements.publish_at, announcements.created_at) desc')
            ->orderByDesc('announcements.id');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.announcements');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->a !== '') {
            $this->open($this->a);
        }
    }

    /**
     * @return Collection<int, Announcement>
     */
    #[Computed]
    public function announcements(): Collection
    {
        return static::listQuery($this->getMember())->limit(self::LIST_LIMIT)->get();
    }

    #[Computed]
    public function selected(): ?Announcement
    {
        if ($this->a === '') {
            return null;
        }

        return $this->announcements()->firstWhere('uuid', $this->a) ?? $this->resolve($this->a);
    }

    public function open(string $uuid): void
    {
        $announcement = $this->resolve($uuid);

        if ($announcement === null) {
            $this->a = '';
            unset($this->selected);

            return;
        }

        app(AnnouncementService::class)->markRead($this->getMember(), $announcement);

        $this->a = $announcement->uuid;
        unset($this->announcements, $this->selected);
    }

    public function close(): void
    {
        $this->a = '';
        unset($this->selected);
    }

    public function acknowledge(string $uuid): void
    {
        $announcement = $this->resolve($uuid);

        if ($announcement === null) {
            Notification::make()->danger()->title(__('announcements.flash.not_available'))->send();

            return;
        }

        try {
            app(AnnouncementService::class)->acknowledge($this->getMember(), $announcement);
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('announcements.flash.not_available'))->send();

            return;
        }

        unset($this->announcements, $this->selected);

        Notification::make()->success()->title(__('announcements.flash.acknowledged'))->send();
    }

    /**
     * The announcement by UUID among those targeting the member (never trusts the argument).
     */
    private function resolve(string $uuid): ?Announcement
    {
        if ($uuid === '') {
            return null;
        }

        return static::listQuery($this->getMember())->where('announcements.uuid', $uuid)->first();
    }
}
