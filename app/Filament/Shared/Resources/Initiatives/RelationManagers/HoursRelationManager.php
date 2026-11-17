<?php

namespace App\Filament\Shared\Resources\Initiatives\RelationManagers;

use App\Enums\HoursStatus;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Volunteering\VolunteerHoursService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Hours logged by the volunteers (Phases 5-6 contract §8.2, ADR P56-L): pending first; the supervisor approves,
 * rejects with a note or approves several at once, through VolunteerHoursService (reviewers never review their own
 * hours; reviewed hours are final).
 */
class HoursRelationManager extends InitiativeRelationManager
{
    protected static string $relationship = 'hours';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedClock;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('models.volunteer_hour.plural');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.volunteer_hour.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.volunteer_hour.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'session', 'initiative']))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw("case status when 'pending' then 0 else 1 end")
                ->orderByDesc('worked_on')
                ->orderByDesc('id'))
            ->recordTitle(fn (VolunteerHour $record): string => self::memberName($record))
            ->columns([
                TextColumn::make('member')
                    ->label(__('models.initiative_volunteer.singular'))
                    ->state(fn (VolunteerHour $record): string => self::memberName($record))
                    ->weight(FontWeight::Medium),
                TextColumn::make('worked_on')
                    ->label(__('models.attributes.worked_on'))
                    ->date(),
                TextColumn::make('hours')
                    ->label(__('models.attributes.hours'))
                    ->numeric(2),
                TextColumn::make('session.title')->visibleFrom('md')
                    ->label(__('models.attributes.session'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('description')->visibleFrom('md')
                    ->label(__('models.attributes.description'))
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('status')
                    ->label(__('models.attributes.hours_status'))
                    ->badge(),
                TextColumn::make('review_note')->visibleFrom('md')
                    ->label(__('models.attributes.review_note'))
                    ->placeholder('—')
                    ->limit(60)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.hours_status'))
                    ->options(HoursStatus::class),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('volunteering.resource.hours.approve'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->authorize(fn (VolunteerHour $record): bool => $this->actor()->can('review', $record))
                    ->requiresConfirmation()
                    ->action(fn (VolunteerHour $record): bool => $this->attempt(
                        function (User $actor) use ($record): void {
                            app(VolunteerHoursService::class)->approve($actor, $record);
                        },
                        'volunteering.resource.hours.approved',
                    )),
                Action::make('reject')
                    ->label(__('volunteering.resource.hours.reject'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->authorize(fn (VolunteerHour $record): bool => $this->actor()->can('review', $record))
                    ->modalHeading(__('volunteering.resource.hours.reject'))
                    ->schema([
                        Textarea::make('review_note')
                            ->label(__('models.attributes.review_note'))
                            ->required()
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(fn (VolunteerHour $record, array $data): bool => $this->attempt(
                        function (User $actor) use ($record, $data): void {
                            app(VolunteerHoursService::class)->reject($actor, $record, (string) ($data['review_note'] ?? ''));
                        },
                        'volunteering.resource.hours.rejected',
                    )),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label(__('volunteering.resource.hours.approve_selected'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->authorize(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        /** @var Collection<int, VolunteerHour> $records */
                        $count = app(VolunteerHoursService::class)->approveMany($this->actor(), $records);

                        Notification::make()
                            ->success()
                            ->title(__('volunteering.resource.hours.approved_many', ['count' => $count]))
                            ->send();
                    }),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClock)
            ->emptyStateHeading(__('volunteering.resource.hours.empty'));
    }

    protected static function memberName(VolunteerHour $record): string
    {
        return $record->user->display_name ?? __('volunteering.deleted_member');
    }
}
