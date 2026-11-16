<?php

namespace App\Filament\Admin\Resources\Departments\Tables;

use App\Filament\Admin\Resources\Departments\Schemas\DepartmentForm;
use App\Filament\Admin\Resources\Faculties\RelationManagers\DepartmentsRelationManager;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\Exports\DepartmentExporter;
use App\Models\Department;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Departments table, shared with the departments tab of the faculty pages. Institution-scoped (ADR-041): the
 * institution column and filter appear while every institution is listed; the bulk deletion authorises each
 * department (DepartmentPolicy), the export is query-scoped.
 */
class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['faculty', 'institution'])->withCount('profiles'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('models.attributes.code'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('admin.common.not_set')),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name'], $search))
                    ->wrap(),
                TextColumn::make('faculty_name')
                    ->label(__('models.attributes.faculty'))
                    ->state(fn (Department $record): string => filled($record->faculty->short_name) ? $record->faculty->short_name : $record->faculty->name)
                    ->tooltip(fn (Department $record): string => $record->faculty->name)
                    ->hiddenOn(DepartmentsRelationManager::class),
                InstitutionFields::column()
                    ->hiddenOn(DepartmentsRelationManager::class),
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
            ])
            ->filters([
                InstitutionFields::filter()
                    ->hiddenOn(DepartmentsRelationManager::class),
                SelectFilter::make('faculty_id')
                    ->label(__('models.attributes.faculty'))
                    ->options(fn (): array => DepartmentForm::facultyOptions())
                    ->searchable()
                    ->hiddenOn(DepartmentsRelationManager::class),
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                static::deleteAction()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(DepartmentExporter::class)
                        ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                        ->options(fn (): array => DepartmentExporter::exportOptions())
                        ->authorize('viewAny'),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedRectangleGroup)
            ->emptyStateHeading(__('admin.departments.empty_state.heading'))
            ->emptyStateDescription(__('admin.departments.empty_state.description'));
    }

    /**
     * Shown disabled, with the reason, when members still belong to the department.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->authorizationTooltip()
            ->authorizationMessage(fn (Department $record): ?string => $record->hasMembers()
                ? __('admin.departments.delete_blocked')
                : null);
    }
}
