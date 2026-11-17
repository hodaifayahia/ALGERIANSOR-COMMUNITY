<?php

namespace App\Filament\Shared\Community\Pages;

use App\Enums\ClubOffice;
use App\Enums\MuteDuration;
use App\Enums\PostType;
use App\Enums\Role;
use App\Enums\SpaceAccess;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Shared\Community\Concerns\HasPostStream;
use App\Filament\Shared\Community\Concerns\InteractsWithModeration;
use App\Filament\Shared\Community\Concerns\InteractsWithPostCards;
use App\Filament\Shared\Community\Schemas\SpaceForm;
use App\Models\Post;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Community\CommunityException;
use App\Support\Community\FeedQuery;
use App\Support\Community\SpaceMembership;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use LogicException;

/**
 * One space: header, posts, about and members tabs (Phase 4 contract §8.1). Abstract base of the student and
 * teacher ViewSpace pages. The space is bound by UUID through the scoped query and answers 404 unless the member can
 * view it; every request re-resolves it by UUID, and every member action resolves its member again inside this space
 * and authorises through SpaceMembership. Owner: p4-spaces.
 */
abstract class SpacePage extends Page
{
    use HasPostStream;
    use InteractsWithModeration;
    use InteractsWithPostCards;

    public const array TABS = ['posts', 'about', 'members'];

    /**
     * Active members listed on the members tab per "load more" step (Phase 9 contract §7.6.2).
     */
    public const int MEMBERS_LIMIT = 60;

    /**
     * Upper bound of the members list, whatever the client sends.
     */
    public const int MEMBERS_MAX = 1000;

    protected static ?string $slug = 'community/spaces/{space}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.community.pages.space';

    #[Locked]
    public string $spaceUuid = '';

    #[Url]
    public string $tab = 'posts';

    #[Url(except: '')]
    public string $type = '';

    /**
     * Active members shown on the members tab (clamped by membersLimit()).
     */
    public int $membersLimit = self::MEMBERS_LIMIT;

    private ?Space $resolvedSpace = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && app(CommunityAccess::class)->canParticipate($user);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'community.space';
    }

    public function mount(Space $space): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $space), 404);

        $this->spaceUuid = $space->uuid;

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'posts';
        }

        if (PostType::tryFrom($this->type) === null) {
            $this->type = '';
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getSpace()->name;
    }

    /**
     * The space header renders the heading.
     */
    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * The space, resolved again by UUID through the scoped query and authorised (404 otherwise). Memoised for one
     * request only.
     */
    public function getSpace(): Space
    {
        if ($this->resolvedSpace !== null) {
            return $this->resolvedSpace;
        }

        $space = Space::query()->where('uuid', $this->spaceUuid)->with('media')->withCount('activeMemberships')->first();

        abort_if($space === null || ! $this->getMember()->can('view', $space), 404);

        return $this->resolvedSpace = $space;
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'posts';
        }
    }

    public function updatedType(): void
    {
        if (PostType::tryFrom($this->type) === null) {
            $this->type = '';
        }
    }

    /**
     * @return Builder<Post>
     */
    protected function postStreamQuery(): Builder
    {
        return app(FeedQuery::class)->space($this->getMember(), $this->getSpace(), PostType::tryFrom($this->type));
    }

    public function membership(): ?SpaceMember
    {
        return app(CommunityAccess::class)->membership($this->getMember(), $this->getSpace());
    }

    public function loadMoreMembers(): void
    {
        $this->membersLimit = min($this->membersLimit() + self::MEMBERS_LIMIT, self::MEMBERS_MAX);
    }

    /**
     * The members-tab page size, clamped to [MEMBERS_LIMIT, MEMBERS_MAX] (the public property comes from the client).
     */
    public function membersLimit(): int
    {
        return min(max($this->membersLimit, self::MEMBERS_LIMIT), self::MEMBERS_MAX);
    }

    public function canManageMembers(): bool
    {
        return $this->getMember()->can('manageMembers', $this->getSpace());
    }

    public function canManageModerators(): bool
    {
        return $this->getMember()->can('manageModerators', $this->getSpace());
    }

    /**
     * The owner and coordinators (about tab), the active members (members tab) and, for those who manage the
     * members, the requests, invitations and bans.
     *
     * @return array{leaders: Collection<int, SpaceMember>, active: Collection<int, SpaceMember>, pending: Collection<int, SpaceMember>, invited: Collection<int, SpaceMember>, banned: Collection<int, SpaceMember>}
     */
    public function memberGroups(): array
    {
        $space = $this->getSpace();
        $base = fn (): Builder => SpaceMember::query()
            ->where('space_id', $space->getKey())
            ->whereHas('user')
            ->with('user.media');

        $leaders = $base()->active()
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('role', [SpaceRole::Owner->value, SpaceRole::Moderator->value])
                ->orWhereNotNull('club_office'))
            ->get();

        $active = $this->tab === 'members'
            ? $base()->active()->orderByRaw('case role when ? then 0 when ? then 1 else 2 end', [SpaceRole::Owner->value, SpaceRole::Moderator->value])
                ->orderBy('joined_at')
                ->limit($this->membersLimit())
                ->get()
            : new Collection;

        $manages = $this->tab === 'members' && $this->canManageMembers();

        return [
            'leaders' => $leaders,
            'active' => $active,
            'pending' => $manages ? $base()->pending()->oldest()->get() : new Collection,
            'invited' => $manages ? $base()->invited()->oldest()->get() : new Collection,
            'banned' => $manages ? $base()->banned()->latest('updated_at')->get() : new Collection,
        ];
    }

    /**
     * Header actions of the viewer's state, rendered by the space header.
     *
     * @return list<string>
     */
    public function stateActions(): array
    {
        return ['join', 'requestToJoin', 'cancelRequest', 'acceptInvitation', 'declineInvitation', 'invite', 'editSpace', 'leave', 'deleteSpace'];
    }

    public function joinAction(): Action
    {
        return Action::make('join')
            ->label(__('spaces.actions.join'))
            ->icon(Heroicon::OutlinedPlus)
            ->visible(fn (): bool => $this->getSpace()->access === SpaceAccess::Open && $this->getMember()->can('join', $this->getSpace()))
            ->action(fn () => $this->attempt(fn (SpaceMembership $service, User $member, Space $space): string => $service->join($member, $space)->isActive() ? 'joined' : 'requested'));
    }

    public function requestToJoinAction(): Action
    {
        return Action::make('requestToJoin')
            ->label(__('spaces.actions.request'))
            ->icon(Heroicon::OutlinedHandRaised)
            ->visible(fn (): bool => $this->getMember()->can('requestToJoin', $this->getSpace()))
            ->action(fn () => $this->attempt(function (SpaceMembership $service, User $member, Space $space): string {
                $service->join($member, $space);

                return 'requested';
            }));
    }

    public function cancelRequestAction(): Action
    {
        return Action::make('cancelRequest')
            ->label(__('spaces.actions.cancel_request'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (): bool => $this->membership()?->status === SpaceMemberStatus::Pending)
            ->action(fn () => $this->attempt(function (SpaceMembership $service, User $member, Space $space): string {
                if (app(CommunityAccess::class)->membership($member, $space)?->status !== SpaceMemberStatus::Pending) {
                    throw new AuthorizationException;
                }

                $service->leave($member, $space);

                return 'request_cancelled';
            }));
    }

    public function acceptInvitationAction(): Action
    {
        return Action::make('acceptInvitation')
            ->label(__('spaces.actions.accept'))
            ->icon(Heroicon::OutlinedCheck)
            ->visible(fn (): bool => $this->getMember()->can('respondToInvitation', $this->getSpace()))
            ->action(fn () => $this->attempt(function (SpaceMembership $service, User $member, Space $space): string {
                $service->acceptInvitation($member, $space);

                return 'accepted';
            }));
    }

    public function declineInvitationAction(): Action
    {
        return Action::make('declineInvitation')
            ->label(__('spaces.actions.decline'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (): bool => $this->getMember()->can('respondToInvitation', $this->getSpace()))
            ->action(function (): void {
                $this->attempt(function (SpaceMembership $service, User $member, Space $space): string {
                    $service->declineInvitation($member, $space);

                    return 'declined';
                });

                if (! $this->canStillView()) {
                    $this->redirect($this->directoryUrl());
                    $this->skipRender();
                }
            });
    }

    public function leaveAction(): Action
    {
        return Action::make('leave')
            ->label(__('spaces.actions.leave'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('spaces.modals.leave.heading'))
            ->modalDescription(__('spaces.modals.leave.description'))
            ->modalSubmitActionLabel(__('spaces.actions.leave'))
            ->visible(fn (): bool => $this->getMember()->can('leave', $this->getSpace()))
            ->action(function (): void {
                $this->attempt(function (SpaceMembership $service, User $member, Space $space): string {
                    $service->leave($member, $space);

                    return 'left';
                });

                if (! $this->canStillView()) {
                    $this->redirect($this->directoryUrl());
                    $this->skipRender();
                }
            });
    }

    public function inviteAction(): Action
    {
        return Action::make('invite')
            ->label(__('spaces.actions.invite'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->visible(fn (): bool => $this->canManageMembers())
            ->modalHeading(__('spaces.modals.invite.heading'))
            ->modalDescription(__('spaces.modals.invite.description'))
            ->modalSubmitActionLabel(__('spaces.modals.invite.submit'))
            ->schema([
                Select::make('invitees')
                    ->label(__('spaces.modals.invite.field'))
                    ->multiple()
                    ->required()
                    ->maxItems(20)
                    ->searchable()
                    ->native(false)
                    ->getSearchResultsUsing(fn (string $search): array => $this->inviteCandidates($search))
                    ->getOptionLabelsUsing(fn (array $values): array => $this->candidateQuery()
                        ->whereIn('uuid', array_filter($values, 'is_string'))
                        ->get(['id', 'uuid', 'name', 'name_ar'])
                        ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                        ->all()),
            ])
            ->action(function (array $data): void {
                $uuids = array_values(array_filter((array) ($data['invitees'] ?? []), 'is_string'));

                $count = 0;

                $this->attempt(function (SpaceMembership $service, User $member, Space $space) use ($uuids, &$count): string {
                    $count = $service->invite($member, $space, $this->candidateQuery()->whereIn('uuid', $uuids)->get());

                    return $count > 0 ? 'invited' : 'invited_none';
                }, function () use (&$count): array {
                    return ['count' => $count];
                });
            });
    }

    public function editSpaceAction(): EditAction
    {
        return EditAction::make('editSpace')
            ->label(__('spaces.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->record(fn (): Space => $this->freshSpace())
            ->modalHeading(__('spaces.actions.edit_heading'))
            ->visible(fn (): bool => $this->getMember()->can('update', $this->getSpace()))
            ->authorize(fn (): bool => $this->getMember()->can('update', $this->freshSpace()))
            ->schema(fn (Schema $schema): Schema => SpaceForm::configure($schema))
            ->mutateDataUsing(fn (array $data): array => Arr::only($data, ['access', 'name', 'description', 'rules']))
            ->successNotificationTitle(__('spaces.toasts.updated'))
            ->after(function (): void {
                $this->resolvedSpace = null;
                app(CommunityAccess::class)->forget();
            });
    }

    public function deleteSpaceAction(): DeleteAction
    {
        return DeleteAction::make('deleteSpace')
            ->label(__('spaces.actions.delete'))
            ->record(fn (): Space => $this->freshSpace())
            ->modalHeading(__('spaces.modals.delete.heading'))
            ->modalDescription(__('spaces.modals.delete.description'))
            ->visible(fn (): bool => $this->getMember()->can('delete', $this->getSpace()))
            ->authorize(fn (): bool => $this->getMember()->can('delete', $this->freshSpace()))
            ->successNotificationTitle(__('spaces.toasts.deleted'))
            ->successRedirectUrl(fn (): string => $this->directoryUrl());
    }

    public function approveAction(): Action
    {
        return $this->memberAction('approve', Heroicon::OutlinedCheck, 'success')
            ->action(fn (array $arguments) => $this->onMember($arguments, fn (SpaceMembership $service, User $actor, SpaceMember $row): mixed => $service->approve($actor, $row), 'approved'));
    }

    public function rejectAction(): Action
    {
        return $this->memberAction('reject', Heroicon::OutlinedXMark, 'gray')
            ->requiresConfirmation()
            ->modalHeading(__('spaces.modals.reject.heading'))
            ->action(fn (array $arguments) => $this->onMember($arguments, function (SpaceMembership $service, User $actor, SpaceMember $row): void {
                $service->reject($actor, $row);
            }, 'rejected'));
    }

    public function changeRoleAction(): Action
    {
        return $this->memberAction('changeRole', Heroicon::OutlinedShieldCheck, 'gray')
            ->visible(fn (): bool => $this->canManageModerators())
            ->schema([
                Select::make('role')
                    ->label(__('spaces.modals.role.field'))
                    ->options([
                        SpaceRole::Member->value => SpaceRole::Member->getLabel(),
                        SpaceRole::Moderator->value => SpaceRole::Moderator->getLabel(),
                    ])
                    ->required()
                    ->native(false),
            ])
            ->fillForm(fn (array $arguments): array => ['role' => $this->memberFromArguments($arguments)->role->value])
            ->action(fn (array $arguments, array $data) => $this->onMember(
                $arguments,
                fn (SpaceMembership $service, User $actor, SpaceMember $row): mixed => $service->changeRole($actor, $row, SpaceRole::tryFrom((string) ($data['role'] ?? '')) ?? SpaceRole::Member),
                'role_changed',
            ));
    }

    public function assignOfficeAction(): Action
    {
        return $this->memberAction('assignOffice', Heroicon::OutlinedIdentification, 'gray')
            ->visible(fn (): bool => $this->getSpace()->isClub() && $this->canManageModerators())
            ->modalDescription(__('spaces.modals.office.description'))
            ->schema([
                Select::make('office')
                    ->label(__('spaces.modals.office.field'))
                    ->options(ClubOffice::class)
                    ->placeholder(__('spaces.modals.office.none'))
                    ->native(false),
            ])
            ->fillForm(fn (array $arguments): array => ['office' => $this->memberFromArguments($arguments)->club_office?->value])
            ->action(fn (array $arguments, array $data) => $this->onMember(
                $arguments,
                fn (SpaceMembership $service, User $actor, SpaceMember $row): mixed => $service->assignOffice($actor, $row, $this->office($data['office'] ?? null)),
                'office_assigned',
            ));
    }

    public function muteAction(): Action
    {
        return $this->memberAction('mute', Heroicon::OutlinedSpeakerXMark, 'warning')
            ->modalDescription(__('spaces.modals.mute.description'))
            ->schema([
                Select::make('duration')
                    ->label(__('spaces.modals.mute.field'))
                    ->options(MuteDuration::class)
                    ->default(MuteDuration::Day->value)
                    ->required()
                    ->native(false),
            ])
            ->action(fn (array $arguments, array $data) => $this->onMember(
                $arguments,
                fn (SpaceMembership $service, User $actor, SpaceMember $row): mixed => $service->mute($actor, $row, $this->duration($data['duration'] ?? null)),
                'muted',
            ));
    }

    public function unmuteAction(): Action
    {
        return $this->memberAction('unmute', Heroicon::OutlinedSpeakerWave, 'gray')
            ->action(fn (array $arguments) => $this->onMember($arguments, fn (SpaceMembership $service, User $actor, SpaceMember $row): mixed => $service->unmute($actor, $row), 'unmuted'));
    }

    public function banAction(): Action
    {
        return $this->memberAction('ban', Heroicon::OutlinedNoSymbol, 'danger')
            ->requiresConfirmation()
            ->modalHeading(__('spaces.modals.ban.heading'))
            ->modalDescription(__('spaces.modals.ban.description'))
            ->action(fn (array $arguments) => $this->onMember($arguments, function (SpaceMembership $service, User $actor, SpaceMember $row): mixed {
                $target = $row->user;
                abort_if($target === null, 404);

                return $service->ban($actor, $this->freshSpace(), $target);
            }, 'banned'));
    }

    public function unbanAction(): Action
    {
        return $this->memberAction('unban', Heroicon::OutlinedArrowUturnLeft, 'gray')
            ->requiresConfirmation()
            ->modalHeading(__('spaces.modals.unban.heading'))
            ->modalDescription(__('spaces.modals.unban.description'))
            ->action(fn (array $arguments) => $this->onMember($arguments, function (SpaceMembership $service, User $actor, SpaceMember $row): void {
                $service->unban($actor, $row);
            }, 'unbanned'));
    }

    public function removeAction(): Action
    {
        return $this->memberAction('remove', Heroicon::OutlinedUserMinus, 'danger')
            ->requiresConfirmation()
            ->modalHeading(__('spaces.modals.remove.heading'))
            ->modalDescription(__('spaces.modals.remove.description'))
            ->action(fn (array $arguments) => $this->onMember($arguments, function (SpaceMembership $service, User $actor, SpaceMember $row): void {
                $service->remove($actor, $row);
            }, 'removed'));
    }

    public function withdrawInvitationAction(): Action
    {
        return $this->memberAction('withdrawInvitation', Heroicon::OutlinedXMark, 'gray')
            ->action(fn (array $arguments) => $this->onMember($arguments, function (SpaceMembership $service, User $actor, SpaceMember $row): mixed {
                if ($row->status !== SpaceMemberStatus::Invited) {
                    throw new AuthorizationException;
                }

                $service->remove($actor, $row);

                return null;
            }, 'invitation_withdrawn'));
    }

    /**
     * A small action on one member row, visible to those who manage the members; the row is named by the member's
     * UUID (`['user' => uuid]`) and resolved again inside this space.
     */
    protected function memberAction(string $name, Heroicon $icon, string $color): Action
    {
        return Action::make($name)
            ->label(__('spaces.member_actions.'.$name))
            ->icon($icon)
            ->color($color)
            ->size('sm')
            ->link()
            ->visible(fn (): bool => $this->canManageMembers());
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function memberFromArguments(array $arguments): SpaceMember
    {
        $uuid = $arguments['user'] ?? null;
        abort_unless(is_string($uuid), 404);

        $userId = User::query()->where('uuid', $uuid)->value('id');

        $member = SpaceMember::query()
            ->where('space_id', $this->getSpace()->getKey())
            ->where('user_id', $userId)
            ->with('space')
            ->first();

        abort_if($member === null, 404);

        return $member;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  Closure(SpaceMembership, User, SpaceMember): mixed  $write
     */
    protected function onMember(array $arguments, Closure $write, string $toast): void
    {
        $row = $this->memberFromArguments($arguments);

        $this->attempt(function (SpaceMembership $service, User $actor) use ($write, $row, $toast): string {
            $write($service, $actor, $row);

            return $toast;
        }, fn (): array => ['name' => (string) $row->user?->display_name]);
    }

    /**
     * Runs a membership write on the space resolved again by UUID, then tells the member how it went.
     *
     * @param  Closure(SpaceMembership, User, Space): string  $write
     * @param  (Closure(): array<string, string|int>)|null  $replace
     */
    protected function attempt(Closure $write, ?Closure $replace = null): void
    {
        $member = $this->getMember();
        $space = $this->freshSpace();

        try {
            $toast = $write(app(SpaceMembership::class), $member, $space);
        } catch (CommunityException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('community.errors.not_allowed'))->send();

            return;
        } finally {
            $this->resolvedSpace = null;
        }

        Notification::make()
            ->success()
            ->title(__('spaces.toasts.'.$toast, ['space' => $space->name, ...($replace === null ? [] : $replace())]))
            ->send();
    }

    /**
     * Members of the space's institution who could be invited: active participants without a row in the space.
     *
     * @return array<string, string>
     */
    protected function inviteCandidates(string $search): array
    {
        $term = '%'.addcslashes(trim($search), '\\%_').'%';

        return $this->candidateQuery()
            ->when(trim($search) !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $query): Builder => $query->where('name', 'like', $term)->orWhere('name_ar', 'like', $term),
            ))
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'uuid', 'name', 'name_ar'])
            ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
            ->all();
    }

    /**
     * @return Builder<User>
     */
    protected function candidateQuery(): Builder
    {
        $space = $this->getSpace();

        return User::query()
            ->active()
            ->where('institution_id', $space->institution_id)
            ->whereKeyNot($this->getMember()->getKey())
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', [Role::Teacher->value, Role::Student->value]))
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->whereIn('name', [Role::Admin->value, Role::InstitutionAdmin->value]))
            ->whereNotIn('id', SpaceMember::query()->where('space_id', $space->getKey())->select('user_id'));
    }

    /**
     * Whether the member still sees the space after leaving it or declining its invitation (invite-only spaces).
     */
    protected function canStillView(): bool
    {
        $space = Space::query()->where('uuid', $this->spaceUuid)->first();

        return $space !== null && $this->getMember()->can('view', $space);
    }

    protected function freshSpace(): Space
    {
        $this->resolvedSpace = null;

        return $this->getSpace();
    }

    protected function directoryUrl(): string
    {
        return route('filament.'.Filament::getCurrentPanel()?->getId().'.pages.community.spaces');
    }

    private function office(mixed $value): ?ClubOffice
    {
        return $value instanceof ClubOffice ? $value : ClubOffice::tryFrom(is_string($value) ? $value : '');
    }

    private function duration(mixed $value): MuteDuration
    {
        return $value instanceof MuteDuration ? $value : (MuteDuration::tryFrom(is_string($value) ? $value : '') ?? MuteDuration::Day);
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
