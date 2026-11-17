<?php

namespace App\Filament\Shared\Resources\Initiatives\RelationManagers;

use App\Models\InitiativeSession;
use App\Models\User;
use App\Support\Volunteering\InitiativeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Sessions of an initiative (Phases 5-6 contract §8.2): dated slots of work shown on the volunteers' calendars.
 * Added and removed through InitiativeService.
 */
class SessionsRelationManager extends InitiativeRelationManager
{
    protected static string $relationship = 'sessions';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedCalendarDays;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('models.initiative_session.plural');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.initiative_session.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.initiative_session.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (InitiativeSession $record): string => $record->title ?? $record->starts_at->isoFormat('LLL'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->placeholder('—'),
                TextColumn::make('starts_at')
                    ->label(__('models.attributes.starts_at'))
                    ->dateTime(),
                TextColumn::make('ends_at')
                    ->label(__('models.attributes.ends_at'))
                    ->dateTime(),
                TextColumn::make('location')
                    ->label(__('models.attributes.location'))
                    ->placeholder('—'),
            ])
            ->headerActions([
                Action::make('addSession')
                    ->label(__('volunteering.resource.sessions.add'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading(__('volunteering.resource.sessions.add'))
                    ->authorize(fn (): bool => $this->canManage())
                    ->schema([
                        TextInput::make('title')
                            ->label(__('models.attributes.title'))
                            ->maxLength(160),
                        DateTimePicker::make('starts_at')
                            ->label(__('models.attributes.starts_at'))
                            ->required()
                            ->seconds(false),
                        DateTimePicker::make('ends_at')
                            ->label(__('models.attributes.ends_at'))
                            ->required()
                            ->seconds(false)
                            ->after('starts_at'),
                        TextInput::make('location')
                            ->label(__('models.attributes.location'))
                            ->maxLength(255),
                    ])
                    ->action(fn (array $data): bool => $this->attempt(
                        fn (User $actor): mixed => app(InitiativeService::class)->addSession($actor, $this->initiative(), $data),
                        'volunteering.resource.sessions.added',
                    )),
            ])
            ->recordActions([
                Action::make('removeSession')
                    ->label(__('volunteering.resource.sessions.remove'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->authorize(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalDescription(__('volunteering.resource.sessions.remove_description'))
                    ->action(fn (InitiativeSession $record): bool => $this->attempt(
                        function (User $actor) use ($record): void {
                            app(InitiativeService::class)->removeSession($actor, $record);
                        },
                        'volunteering.resource.sessions.removed',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading(__('volunteering.resource.sessions.empty'));
    }
}
