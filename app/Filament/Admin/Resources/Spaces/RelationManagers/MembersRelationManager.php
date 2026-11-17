<?php

namespace App\Filament\Admin\Resources\Spaces\RelationManagers;

use App\Enums\ClubOffice;
use App\Enums\MuteDuration;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Admin\Resources\Spaces\Support\SpaceParticipants;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\SpaceMembership;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Membership rows of a space (Phase 4 contract §8.3): owner first, then coordinators and members, with requests,
 * invitations and bans. Administrators add members, change roles, assign club offices, mute, ban and remove; every
 * write goes through SpaceMembership, which authorises again (SpacePolicy) and refuses acting on the owner. Rows are
 * authorised by SpaceMemberPolicy (Update:Space in the space's institution).
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('community-admin.members.title');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.space_member.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.space_member.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'space']))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw("case role when 'owner' then 0 when 'moderator' then 1 else 2 end")
                ->orderBy('id'))
            ->recordTitle(fn (SpaceMember $record): string => self::memberName($record))
            ->columns([
                TextColumn::make('member')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (SpaceMember $record): string => self::memberName($record))
                    ->description(fn (SpaceMember $record): ?string => $record->user?->email)
                    ->weight(FontWeight::Medium),
                TextColumn::make('role')
                    ->label(__('models.attributes.space_role'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('models.attributes.status'))
                    ->badge(),
                TextColumn::make('club_office')
                    ->label(__('models.attributes.club_office'))
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->visible(fn (): bool => $this->space()->isClub()),
                TextColumn::make('muted_until')
                    ->label(__('models.attributes.muted_until'))
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('joined_at')
                    ->label(__('models.attributes.joined_at'))
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.status'))
                    ->options(SpaceMemberStatus::class),
                SelectFilter::make('role')
                    ->label(__('models.attributes.space_role'))
                    ->options(SpaceRole::class),
            ])
            ->headerActions([
                $this->addMemberAction(),
            ])
            ->recordActions([
                ActionGroup::make([
                    $this->changeRoleAction(),
                    $this->assignOfficeAction(),
                    $this->muteAction(),
                    $this->unmuteAction(),
                    $this->banAction(),
                    $this->unbanAction(),
                    $this->removeAction(),
                ])
                    ->label(__('community-admin.table.more_actions'))
                    ->tooltip(__('community-admin.table.more_actions')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading(__('community-admin.members.empty_heading'))
            ->emptyStateDescription(__('community-admin.members.empty_description'));
    }

    protected function addMemberAction(): Action
    {
        return Action::make('addMember')
            ->label(__('community-admin.members.actions.add'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->modalHeading(__('community-admin.members.actions.add'))
            ->authorize(fn (): bool => $this->actor()->can('manageMembers', $this->space()))
            ->visible(fn (): bool => ! $this->space()->trashed())
            ->schema([
                Select::make('user_id')
                    ->label(__('community-admin.members.fields.user'))
                    ->helperText(__('community-admin.members.fields.user_help'))
                    ->required()
                    ->searchable()
                    ->native(false)
                    ->getSearchResultsUsing(fn (string $search): array => SpaceParticipants::search($this->institutionId(), $search, $this->space()))
                    ->getOptionLabelUsing(fn (mixed $value): ?string => SpaceParticipants::labelOf($this->institutionId(), $value))
                    ->rule(fn (): Closure => SpaceParticipants::rule(fn (): int => $this->institutionId())),
                Select::make('role')
                    ->label(__('models.attributes.space_role'))
                    ->options(self::roleOptions())
                    ->default(SpaceRole::Member->value)
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data): void {
                $user = SpaceParticipants::find($this->institutionId(), $data['user_id'] ?? null);
                $role = self::enumState(SpaceRole::class, $data['role'] ?? null) ?? SpaceRole::Member;

                if ($user === null) {
                    $this->refuse(__('community-admin.validation.not_participant'));

                    return;
                }

                $this->attempt(
                    fn (SpaceMembership $membership, User $actor): mixed => $membership->addMember($actor, $this->space(), $user, $role),
                    'community-admin.members.notifications.added',
                );
            });
    }

    protected function changeRoleAction(): Action
    {
        return Action::make('changeRole')
            ->label(__('community-admin.members.actions.change_role'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => $record->isActive() && $record->role !== SpaceRole::Owner)
            ->fillForm(fn (SpaceMember $record): array => ['role' => $record->role->value])
            ->schema([
                Select::make('role')
                    ->label(__('models.attributes.space_role'))
                    ->options(self::roleOptions())
                    ->required()
                    ->native(false),
            ])
            ->action(function (SpaceMember $record, array $data): void {
                $role = self::enumState(SpaceRole::class, $data['role'] ?? null) ?? SpaceRole::Member;

                $this->attempt(
                    fn (SpaceMembership $membership, User $actor): mixed => $membership->changeRole($actor, $record, $role),
                    'community-admin.members.notifications.role_changed',
                );
            });
    }

    protected function assignOfficeAction(): Action
    {
        return Action::make('assignOffice')
            ->label(__('community-admin.members.actions.assign_office'))
            ->icon(Heroicon::OutlinedIdentification)
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => $this->space()->isClub() && $record->isActive())
            ->fillForm(fn (SpaceMember $record): array => ['club_office' => $record->club_office?->value])
            ->schema([
                Select::make('club_office')
                    ->label(__('models.attributes.club_office'))
                    ->helperText(__('community-admin.members.fields.office_help'))
                    ->options(ClubOffice::class)
                    ->placeholder(__('community-admin.members.fields.no_office'))
                    ->native(false),
            ])
            ->action(function (SpaceMember $record, array $data): void {
                $office = self::enumState(ClubOffice::class, $data['club_office'] ?? null);

                $this->attempt(
                    fn (SpaceMembership $membership, User $actor): mixed => $membership->assignOffice($actor, $record, $office),
                    'community-admin.members.notifications.office_assigned',
                );
            });
    }

    protected function muteAction(): Action
    {
        return Action::make('mute')
            ->label(__('community-admin.members.actions.mute'))
            ->icon(Heroicon::OutlinedSpeakerXMark)
            ->color('warning')
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => $record->isActive() && ! $record->isOwner() && ! $record->isMuted())
            ->modalDescription(__('community-admin.members.actions.mute_description'))
            ->schema([
                Select::make('duration')
                    ->label(__('community-admin.members.fields.duration'))
                    ->options(MuteDuration::class)
                    ->default(MuteDuration::Day->value)
                    ->required()
                    ->native(false),
            ])
            ->action(function (SpaceMember $record, array $data): void {
                $duration = self::enumState(MuteDuration::class, $data['duration'] ?? null) ?? MuteDuration::Day;

                $this->attempt(
                    fn (SpaceMembership $membership, User $actor): mixed => $membership->mute($actor, $record, $duration),
                    'community-admin.members.notifications.muted',
                );
            });
    }

    protected function unmuteAction(): Action
    {
        return Action::make('unmute')
            ->label(__('community-admin.members.actions.unmute'))
            ->icon(Heroicon::OutlinedSpeakerWave)
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => $record->isMuted())
            ->requiresConfirmation()
            ->action(fn (SpaceMember $record): mixed => $this->attempt(
                fn (SpaceMembership $membership, User $actor): mixed => $membership->unmute($actor, $record),
                'community-admin.members.notifications.unmuted',
            ));
    }

    protected function banAction(): Action
    {
        return Action::make('ban')
            ->label(__('community-admin.members.actions.ban'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => ! $record->isBanned() && $record->role !== SpaceRole::Owner)
            ->requiresConfirmation()
            ->modalDescription(__('community-admin.members.actions.ban_description'))
            ->action(function (SpaceMember $record): void {
                $user = $record->user;

                if ($user === null) {
                    $this->refuse(__('community-admin.validation.not_participant'));

                    return;
                }

                $this->attempt(
                    fn (SpaceMembership $membership, User $actor): mixed => $membership->ban($actor, $this->space(), $user),
                    'community-admin.members.notifications.banned',
                );
            });
    }

    protected function unbanAction(): Action
    {
        return Action::make('unban')
            ->label(__('community-admin.members.actions.unban'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->authorize('update')
            ->visible(fn (SpaceMember $record): bool => $record->isBanned())
            ->requiresConfirmation()
            ->modalDescription(__('community-admin.members.actions.unban_description'))
            ->action(fn (SpaceMember $record): mixed => $this->attempt(
                function (SpaceMembership $membership, User $actor) use ($record): void {
                    $membership->unban($actor, $record);
                },
                'community-admin.members.notifications.unbanned',
            ));
    }

    protected function removeAction(): Action
    {
        return Action::make('remove')
            ->label(__('community-admin.members.actions.remove'))
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('danger')
            ->authorize('delete')
            ->visible(fn (SpaceMember $record): bool => in_array($record->status, [SpaceMemberStatus::Active, SpaceMemberStatus::Invited], true)
                && $record->role !== SpaceRole::Owner)
            ->requiresConfirmation()
            ->modalDescription(__('community-admin.members.actions.remove_description'))
            ->action(fn (SpaceMember $record): mixed => $this->attempt(
                function (SpaceMembership $membership, User $actor) use ($record): void {
                    $membership->remove($actor, $record);
                },
                'community-admin.members.notifications.removed',
            ));
    }

    /**
     * Runs a SpaceMembership write and reports its outcome; business refusals become a danger notification.
     *
     * @param  Closure(SpaceMembership, User): mixed  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write(app(SpaceMembership::class), $this->actor());
        } catch (CommunityException $exception) {
            $this->refuse($exception->getMessage());

            return false;
        }

        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    /**
     * Coordinator or member: ownership changes in the space form (transferOwnership).
     *
     * @return array<string, string>
     */
    protected static function roleOptions(): array
    {
        return [
            SpaceRole::Member->value => (string) SpaceRole::Member->getLabel(),
            SpaceRole::Moderator->value => (string) SpaceRole::Moderator->getLabel(),
        ];
    }

    /**
     * A select state as its enum case: enum-backed selects give the case, others its value.
     *
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum|null
     */
    protected static function enumState(string $enum, mixed $state): ?BackedEnum
    {
        if ($state instanceof $enum) {
            return $state;
        }

        return is_string($state) || is_int($state) ? $enum::tryFrom($state) : null;
    }

    protected static function memberName(SpaceMember $record): string
    {
        return $record->user->display_name ?? __('community.common.deleted_member');
    }

    protected function space(): Space
    {
        $space = $this->getOwnerRecord();

        if (! $space instanceof Space) {
            throw new LogicException('The members relation manager belongs to a space.');
        }

        return $space;
    }

    protected function institutionId(): int
    {
        return (int) $this->space()->institution_id;
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Space member actions need an authenticated administrator.');
        }

        return $user;
    }
}
