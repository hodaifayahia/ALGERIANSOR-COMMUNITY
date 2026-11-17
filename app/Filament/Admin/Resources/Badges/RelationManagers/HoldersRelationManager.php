<?php

namespace App\Filament\Admin\Resources\Badges\RelationManagers;

use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Badge;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\RecognitionException;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Holders of a badge (Phase 8 contract §8.2, ADR P8-I): members of the current institution (every institution for a
 * national view) with the award date, the administrator (none = automatic) and the reason. Manual award and revoke go
 * through BadgeAwarder (never Filament's attach / detach), which authorises `award` / `revoke` per member.
 */
class HoldersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUserGroup;

    /** @var array<int, string> */
    private array $awarderNames = [];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('recognition.badges.holders');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (User $record): string => $record->display_name)
            ->modifyQueryUsing(fn (Builder $query): Builder => $this->scoped($query))
            ->defaultSort('badge_user.awarded_at', 'desc')
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('recognition.leaderboard.member'))
                    ->state(fn (User $record): string => $record->display_name)
                    ->description(fn (User $record): ?string => InstitutionFields::listsEveryInstitution() ? InstitutionFields::name($record->institution_id) : null),
                TextColumn::make('awarded_at')
                    ->label(__('models.attributes.awarded_at'))
                    ->dateTime(),
                TextColumn::make('awarded_by')
                    ->label(__('models.attributes.awarded_by'))
                    ->state(fn (User $record): string => $this->awarderName($record->getAttribute('awarded_by'))),
                TextColumn::make('reason')
                    ->label(__('recognition.reason'))
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->headerActions([
                Action::make('award')
                    ->label(__('recognition.badges.actions.award'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('award', $this->badge()))
                    ->schema([
                        Select::make('user_id')
                            ->label(__('recognition.leaderboard.member'))
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => $this->candidates()
                                ->where(fn (Builder $query) => $query
                                    ->where('users.name', 'like', '%'.$search.'%')
                                    ->orWhere('users.email', 'like', '%'.$search.'%'))
                                ->orderBy('users.name')
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->display_name])
                                ->all())
                            ->getOptionLabelUsing(fn (mixed $value): ?string => $this->candidates()->whereKey((int) $value)->first()?->display_name),
                        Textarea::make('reason')
                            ->label(__('recognition.reason'))
                            ->required()
                            ->maxLength((int) config('asr.recognition.reason_max', 255))
                            ->rows(2),
                    ])
                    ->action(function (array $data): void {
                        $member = $this->candidates()->whereKey((int) ($data['user_id'] ?? 0))->first();

                        $this->run(function (User $actor) use ($member, $data): void {
                            if (! $member instanceof User) {
                                throw RecognitionException::because('invalid_member');
                            }

                            app(BadgeAwarder::class)->award($actor, $this->badge(), $member, (string) ($data['reason'] ?? ''));
                        }, 'recognition.badges.toasts.awarded');
                    }),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label(__('recognition.badges.actions.revoke'))
                    ->icon(Heroicon::OutlinedMinusCircle)
                    ->color('danger')
                    ->visible(fn (User $record): bool => (bool) auth()->user()?->can('revoke', [$this->badge(), $record]))
                    ->modalDescription(__('recognition.badges.actions.revoke_description'))
                    ->schema([
                        Textarea::make('reason')
                            ->label(__('recognition.reason'))
                            ->required()
                            ->maxLength((int) config('asr.recognition.reason_max', 255))
                            ->rows(2),
                    ])
                    ->action(fn (User $record, array $data) => $this->run(
                        fn (User $actor) => app(BadgeAwarder::class)->revoke($actor, $this->badge(), $record, (string) ($data['reason'] ?? '')),
                        'recognition.badges.toasts.revoked',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading(__('recognition.badges.holders_empty'));
    }

    /**
     * The holders list follows the institution the administrator works in (the relation itself is national).
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function scoped(Builder $query): Builder
    {
        $institutionId = CurrentInstitution::instance()->id();

        if ($institutionId !== null) {
            $query->where('users.institution_id', $institutionId);
        }

        return $query;
    }

    /**
     * Active students and teachers the administrator may award: the current institution, every institution for a
     * national view.
     *
     * @return Builder<User>
     */
    private function candidates(): Builder
    {
        $query = User::withoutInstitutionScope()
            ->active()
            ->role([Role::Student->value, Role::Teacher->value])
            ->whereNotNull('users.institution_id');

        $institutionId = CurrentInstitution::instance()->id();

        if ($institutionId !== null) {
            $query->where('users.institution_id', $institutionId);
        }

        return $query;
    }

    private function awarderName(mixed $userId): string
    {
        if ($userId === null) {
            return __('recognition.badges.automatic');
        }

        $userId = (int) $userId;

        if (! array_key_exists($userId, $this->awarderNames)) {
            $this->awarderNames[$userId] = User::withoutInstitutionScope()->withTrashed()->find($userId)->display_name ?? '—';
        }

        return $this->awarderNames[$userId];
    }

    /**
     * @param  Closure(User): mixed  $write
     */
    private function run(Closure $write, string $successKey): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        try {
            $write($actor);
        } catch (RecognitionException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__($successKey))->send();
    }

    private function badge(): Badge
    {
        $badge = $this->getOwnerRecord();
        assert($badge instanceof Badge);

        return $badge;
    }
}
