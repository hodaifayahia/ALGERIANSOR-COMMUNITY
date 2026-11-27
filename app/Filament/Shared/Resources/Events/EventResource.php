<?php

namespace App\Filament\Shared\Resources\Events;

use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Resources\Events\Pages\CreateEvent;
use App\Filament\Shared\Resources\Events\Pages\EditEvent;
use App\Filament\Shared\Resources\Events\Pages\ListEvents;
use App\Filament\Shared\Resources\Events\RelationManagers\RegistrationsRelationManager;
use App\Filament\Shared\Resources\Events\Schemas\EventForm;
use App\Filament\Shared\Resources\Events\Tables\EventsTable;
use App\Models\Event;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Events (Phases 5-6 contract §8.2): schedule, place or link, capacity, publication, registrations and check-in. Shared by /admin (Shield permissions, institution scope) and
 * /teacher (rule-based: only the records the teacher owns, through getEloquentQuery() and EventPolicy), registered
 * explicitly in both panel providers (ADR P56-A). The registrations relation manager sits below the edit form; writes
 * go through EventService and RegistrationService.
 */
class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $slug = 'manage/events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.event.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.event.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::isTeacherPanel() ? null : NavigationGroup::Activities;
    }

    public static function getNavigationSort(): ?int
    {
        return static::isTeacherPanel() ? 10 : 10;
    }

    public static function getNavigationLabel(): string
    {
        return static::isTeacherPanel() ? __('navigation.pages.my_events') : static::getPluralModelLabel();
    }

    /**
     * Teachers see only their own records; administrators the records of their institution scope.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (static::isTeacherPanel()) {
            $query->where($query->qualifyColumn('organizer_id'), Filament::auth()->id() ?? 0);
        }

        return $query;
    }

    /**
     * Deleted events stay reachable from their edit page (its restore and force delete actions), within the same
     * scope as getEloquentQuery() (a teacher still only reaches their own events).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Schema $schema): Schema
    {
        return EventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),

            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }

    protected static function isTeacherPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teacher';
    }
}
