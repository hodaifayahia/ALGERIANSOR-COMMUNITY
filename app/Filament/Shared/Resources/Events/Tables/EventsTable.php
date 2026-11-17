<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\Tables;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Resources\Events\Actions\EventActions;
use App\Models\Event;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Table of EventResource (Phases 5-6 contract §8.2): title, type, start, format, status, seats taken / capacity and
 * waiting list, institution (all-institutions view); soonest first. Record actions publish, cancel, check-in page and
 * attendance export (EventActions), edit and delete (EventPolicy).
 */
class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('institution')
                ->withCount([
                    'registrations as registered_count' => fn (Builder $registrations): Builder => $registrations->where('status', RegistrationStatus::Registered->value),
                    'registrations as waitlisted_count' => fn (Builder $registrations): Builder => $registrations->where('status', RegistrationStatus::Waitlisted->value),
                ]))
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')->visibleFrom('md')
                    ->label(__('models.attributes.event_type'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('starts_at')
                    ->label(__('models.attributes.starts_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                IconColumn::make('format')->visibleFrom('md')
                    ->label(__('models.attributes.event_format'))
                    ->tooltip(fn (Event $record): string => (string) $record->format->getLabel()),
                TextColumn::make('status')
                    ->label(__('models.attributes.event_status'))
                    ->badge(),
                TextColumn::make('registered_count')->visibleFrom('md')
                    ->label(__('events.table.seats'))
                    ->state(fn (Event $record): string => $record->capacity === null
                        ? (string) $record->registeredCount()
                        : $record->registeredCount().' / '.$record->capacity)
                    ->alignCenter(),
                TextColumn::make('waitlisted_count')->visibleFrom('md')
                    ->label(__('events.table.waitlist'))
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                IconColumn::make('is_public')->visibleFrom('md')
                    ->label(__('events.table.public'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.event_status'))
                    ->options(EventStatus::class),
                SelectFilter::make('type')
                    ->label(__('models.attributes.event_type'))
                    ->options(EventType::class),
                SelectFilter::make('format')
                    ->label(__('models.attributes.event_format'))
                    ->options(EventFormat::class),
                InstitutionFields::filter(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    EventActions::publish(),
                    EventActions::checkIn(),
                    EventActions::export(),
                    EventActions::cancel(),
                    EventActions::delete(DeleteAction::make()),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->label(__('events.table.more_actions'))
                    ->tooltip(__('events.table.more_actions')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading(__('events.table.empty_heading'))
            ->emptyStateDescription(__('events.table.empty_description'));
    }
}
