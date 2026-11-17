<?php

namespace App\Filament\Shared\Resources\Initiatives\RelationManagers;

use App\Enums\VolunteerStatus;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Support\Volunteering\InitiativeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Volunteers of an initiative (Phases 5-6 contract §8.2, ADR P56-L): sign-up is immediate; the supervisor can remove
 * an active volunteer (through InitiativeService), who cannot sign up again.
 */
class VolunteersRelationManager extends InitiativeRelationManager
{
    protected static string $relationship = 'volunteers';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUsers;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('models.initiative_volunteer.plural');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.initiative_volunteer.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.initiative_volunteer.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw("case status when 'active' then 0 else 1 end")
                ->orderBy('joined_at'))
            ->recordTitle(fn (InitiativeVolunteer $record): string => self::memberName($record))
            ->columns([
                TextColumn::make('member')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (InitiativeVolunteer $record): string => self::memberName($record))
                    ->description(fn (InitiativeVolunteer $record): ?string => $record->user?->email)
                    ->weight(FontWeight::Medium),
                TextColumn::make('status')
                    ->label(__('models.attributes.volunteer_status'))
                    ->badge(),
                TextColumn::make('joined_at')
                    ->label(__('models.attributes.joined_at'))
                    ->date(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.volunteer_status'))
                    ->options(VolunteerStatus::class),
            ])
            ->recordActions([
                Action::make('removeVolunteer')
                    ->label(__('volunteering.resource.volunteers.remove'))
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (InitiativeVolunteer $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->modalDescription(__('volunteering.resource.volunteers.remove_description'))
                    ->action(fn (InitiativeVolunteer $record): bool => $this->attempt(
                        function (User $actor) use ($record): void {
                            app(InitiativeService::class)->removeVolunteer($actor, $record);
                        },
                        'volunteering.resource.volunteers.removed',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading(__('volunteering.resource.volunteers.empty'));
    }

    protected static function memberName(InitiativeVolunteer $record): string
    {
        return $record->user->display_name ?? __('volunteering.deleted_member');
    }
}
