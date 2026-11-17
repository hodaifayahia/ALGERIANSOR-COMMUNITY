<?php

namespace App\Filament\Shared\Community\Pages;

use App\Enums\SpaceAccess;
use App\Enums\SpaceMemberStatus;
use App\Filament\Shared\Community\Schemas\SpaceForm;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Community\CommunityException;
use App\Support\Community\SpaceMembership;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use LogicException;

/**
 * The directory of spaces and clubs (Phase 4 contract §8.1). Abstract base of the student and teacher Spaces pages
 * (same URL in both panels, ADR P4-A). Tabs: the member's spaces, spaces to discover (open and on request, not
 * joined yet), clubs and invitations; a name search; cards with the viewer's state and its one-click actions; teachers
 * create a space. Owner: p4-spaces.
 */
abstract class SpacesPage extends Page
{
    /**
     * The directory tabs.
     */
    public const array TABS = ['mine', 'discover', 'clubs', 'invitations'];

    public const int PER_PAGE = 24;

    protected static ?string $slug = 'community/spaces';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.community.pages.spaces';

    #[Url]
    public string $tab = 'mine';

    #[Url(except: '')]
    public string $search = '';

    public int $limit = self::PER_PAGE;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && app(CommunityAccess::class)->canParticipate($user);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.community_spaces');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.community_spaces');
    }

    public function getSubheading(): ?string
    {
        return __('spaces.directory.subheading');
    }

    /**
     * Active on the directory and on a space page (`…pages.community.space`).
     *
     * @return list<string>
     */
    public static function getNavigationItemActiveRoutePattern(): array
    {
        $routeName = static::getRouteName();

        return [$routeName, Str::beforeLast($routeName, '.').'.space'];
    }

    public function mount(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'mine';
        }
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'mine';
        }

        $this->limit = self::PER_PAGE;
    }

    public function updatedSearch(): void
    {
        $this->search = Str::limit(trim($this->search), 100, '');
        $this->limit = self::PER_PAGE;
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + self::PER_PAGE, (int) config('asr.community.max_per_page', 150));
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->createSpaceAction()];
    }

    /**
     * Teachers create an ordinary space they own; the cover is saved by the form after creation.
     */
    public function createSpaceAction(): CreateAction
    {
        return CreateAction::make('createSpace')
            ->label(__('spaces.actions.create'))
            ->icon(Heroicon::OutlinedPlus)
            ->model(Space::class)
            ->modalHeading(__('spaces.actions.create_heading'))
            ->modalDescription(__('spaces.actions.create_description'))
            ->modalSubmitActionLabel(__('spaces.actions.create_submit'))
            ->createAnother(false)
            ->visible(fn (): bool => $this->getMember()->can('create', Space::class))
            ->schema(fn (Schema $schema): Schema => SpaceForm::configure($schema))
            ->using(fn (array $data): Space => app(SpaceMembership::class)->createSpace(
                $this->getMember(),
                Arr::only($data, ['access', 'name', 'description', 'rules']),
            ))
            ->successNotificationTitle(__('spaces.toasts.created'))
            ->successRedirectUrl(fn (Space $record): string => $this->spaceUrl($record));
    }

    /**
     * Tab => [label, badge count or null].
     *
     * @return array<string, array{label: string, badge: int|null}>
     */
    public function tabs(): array
    {
        $invitations = SpaceMember::query()
            ->invited()
            ->where('user_id', $this->getMember()->getKey())
            ->whereIn('space_id', Space::query()->select('id'))
            ->count();

        $tabs = [];

        foreach (self::TABS as $tab) {
            $tabs[$tab] = [
                'label' => __('spaces.tabs.'.$tab),
                'badge' => $tab === 'invitations' && $invitations > 0 ? $invitations : null,
            ];
        }

        return $tabs;
    }

    /**
     * The spaces of the current tab, with the viewer's memberships preloaded.
     *
     * @return Collection<int, Space>
     */
    public function spaces(): Collection
    {
        $spaces = $this->spacesQuery()
            ->with('media')
            ->withCount('activeMemberships')
            ->ordered()
            ->limit($this->limit + 1)
            ->get();

        app(CommunityAccess::class)->preload($this->getMember(), $spaces);

        return $spaces;
    }

    /**
     * The viewer's row in a listed space (preloaded by spaces()).
     */
    public function membershipFor(Space $space): ?SpaceMember
    {
        return app(CommunityAccess::class)->membership($this->getMember(), $space);
    }

    public function hasMore(int $loaded): bool
    {
        return $loaded > $this->limit && $this->limit < (int) config('asr.community.max_per_page', 150);
    }

    /**
     * @return Builder<Space>
     */
    protected function spacesQuery(): Builder
    {
        $member = $this->getMember();
        $access = app(CommunityAccess::class);
        $query = Space::query()->visibleTo($member);

        match ($this->tab) {
            'discover' => $query->communities()
                ->whereIn('access', [SpaceAccess::Open->value, SpaceAccess::Request->value])
                ->whereNotIn('id', $access->memberSpaceIdsQuery($member)),
            'clubs' => $query->clubs(),
            'invitations' => $query->whereIn('id', DB::table('space_members')
                ->select('space_id')
                ->where('user_id', $member->getKey())
                ->where('status', SpaceMemberStatus::Invited->value)),
            default => $query->whereIn('id', $access->memberSpaceIdsQuery($member)),
        };

        $search = trim($this->search);

        if ($search !== '') {
            $query->where('name', 'like', '%'.addcslashes($search, '\\%_').'%');
        }

        return $query;
    }

    public function join(string $uuid): void
    {
        $this->attempt($uuid, function (SpaceMembership $membership, User $member, Space $space): string {
            $row = $membership->join($member, $space);

            return $row->status === SpaceMemberStatus::Pending ? 'requested' : 'joined';
        });
    }

    public function cancelRequest(string $uuid): void
    {
        $this->attempt($uuid, function (SpaceMembership $membership, User $member, Space $space): string {
            if (app(CommunityAccess::class)->membership($member, $space)?->status !== SpaceMemberStatus::Pending) {
                throw new AuthorizationException;
            }

            $membership->leave($member, $space);

            return 'request_cancelled';
        });
    }

    public function acceptInvitation(string $uuid): void
    {
        $this->attempt($uuid, function (SpaceMembership $membership, User $member, Space $space): string {
            $membership->acceptInvitation($member, $space);

            return 'accepted';
        });
    }

    public function declineInvitation(string $uuid): void
    {
        $this->attempt($uuid, function (SpaceMembership $membership, User $member, Space $space): string {
            $membership->declineInvitation($member, $space);

            return 'declined';
        });
    }

    /**
     * The link to a space page in the current panel.
     */
    public function spaceUrl(Space $space): string
    {
        return route('filament.'.Filament::getCurrentPanel()?->getId().'.pages.community.space', ['space' => $space->uuid]);
    }

    /**
     * Runs a membership write on a space resolved again by UUID (404 when the member cannot see it), then tells
     * the member how it went: `spaces.toasts.<key>` on success, the refusal otherwise.
     *
     * @param  Closure(SpaceMembership, User, Space): string  $write
     */
    protected function attempt(string $uuid, Closure $write): void
    {
        $member = $this->getMember();
        $space = Space::query()->where('uuid', $uuid)->first();

        abort_if($space === null || ! $member->can('view', $space), 404);

        try {
            $toast = $write(app(SpaceMembership::class), $member, $space);
        } catch (CommunityException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('community.errors.not_allowed'))->send();

            return;
        }

        Notification::make()->success()->title(__('spaces.toasts.'.$toast, ['space' => $space->name]))->send();
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The community needs a signed-in member.');
        }

        return $user;
    }
}
