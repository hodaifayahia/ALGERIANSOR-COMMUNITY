<?php

namespace App\Filament\Admin\Resources\Users\RelationManagers;

use App\Filament\Admin\Resources\Activities\Schemas\ActivityInfolist;
use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use App\Filament\Admin\Resources\Activities\Tables\ActivitiesTable;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit entries about the member (account changes, status decisions, access changes, impersonation),
 * read-only. Shown only to members allowed to read the audit trail (ActivityPolicy::viewAny).
 */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activitiesAsSubject';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentList;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.users.sections.activity');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function infolist(Schema $schema): Schema
    {
        return ActivityInfolist::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('models.activity.singular'))
            ->pluralModelLabel(__('models.activity.plural'))
            ->modifyQueryUsing(fn (Builder $query): Builder => ActivitiesTable::withRelations($query))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns(ActivitiesTable::columns(withSubject: false))
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->modalHeading(fn (Activity $record): string => ActivityPresenter::eventLabel($record->event)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading(__('admin.activities.empty_state.heading'))
            ->emptyStateDescription(__('admin.users.activity_empty'));
    }
}
