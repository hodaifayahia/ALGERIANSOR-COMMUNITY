<?php

namespace App\Filament\Admin\Resources\Faculties\Tables;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\Exports\FacultyExporter;
use App\Models\Faculty;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faculties table, institution-scoped (ADR-041). The institution column and filter appear while every institution
 * is listed; the bulk deletion authorises each faculty (FacultyPolicy), the export is query-scoped.
 */
class FacultiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('institution')->withCount(['departments', 'profiles']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('models.attributes.code'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->description(fn (Faculty $record): ?string => filled($record->short_name) ? $record->short_name : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name', 'short_name'], $search))
                    ->wrap(),
                InstitutionFields::column(),
                TextColumn::make('departments_count')
                    ->label(__('admin.faculties.fields.departments_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('profiles_count')
                    ->label(__('models.attributes.members_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('sort_order')
                    ->label(__('models.attributes.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label(__('models.attributes.is_active'))
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('updated_at')
                    ->label(__('models.attributes.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                InstitutionFields::filter(),
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                static::deleteAction()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(FacultyExporter::class)
                        ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                        ->options(fn (): array => FacultyExporter::exportOptions())
                        ->authorize('viewAny'),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBuildingLibrary)
            ->emptyStateHeading(__('admin.faculties.empty_state.heading'))
            ->emptyStateDescription(__('admin.faculties.empty_state.description'));
    }

    /**
     * Shown disabled, with the reason, when the faculty still has departments or members.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->authorizationTooltip()
            ->authorizationMessage(fn (Faculty $record): ?string => $record->hasDependents()
                ? __('admin.faculties.delete_blocked')
                : null);
    }
}
