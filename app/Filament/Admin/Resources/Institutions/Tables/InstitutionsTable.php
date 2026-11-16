<?php

namespace App\Filament\Admin\Resources\Institutions\Tables;

use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\Institution;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Institutions list: logo (or initials), name, code, members, faculties, activity and registration state.
 * The logo and the counts are loaded with the page (no query per row for them).
 */
class InstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => InstitutionResource::withDependentCounts($query->with('media')))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                ImageColumn::make('logo')
                    ->label(__('models.attributes.logo'))
                    ->state(fn (Institution $record): string => $record->logoUrl() ?? app(InitialsAvatarProvider::class)->get($record))
                    ->alt(fn (Institution $record): string => __('institutions.table.logo_alt', ['name' => $record->name]))
                    ->circular()
                    ->imageSize(36),
                TextColumn::make('name')
                    ->label(__('institutions.fields.name'))
                    ->description(fn (Institution $record): ?string => filled($record->city) ? $record->city : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name', 'short_name', 'city'], $search))
                    ->wrap(),
                TextColumn::make('code')
                    ->label(__('models.attributes.code'))
                    ->badge()
                    ->color(fn (Institution $record): string => $record->isPrimary() ? 'primary' : 'gray')
                    ->tooltip(fn (Institution $record): ?string => $record->isPrimary() ? __('institutions.fields.primary') : null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label(__('models.attributes.users_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('faculties_count')
                    ->label(__('models.attributes.faculties_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label(__('models.attributes.is_active'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('registration_open')
                    ->label(__('models.attributes.registration_open'))
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('sort_order')
                    ->label(__('models.attributes.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('models.attributes.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
                TernaryFilter::make('registration_open')
                    ->label(__('models.attributes.registration_open')),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                static::deleteAction()->iconButton(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBuildingLibrary)
            ->emptyStateHeading(__('institutions.empty_state.heading'))
            ->emptyStateDescription(__('institutions.empty_state.description'));
    }

    /**
     * Shown to national administrators only (nobody else may ever delete an institution), disabled with the reason
     * for the primary institution and for institutions that still have faculties, members or local causes
     * (InstitutionPolicy, Institution::hasDependents()).
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (): bool => InstitutionResource::actorIsNational())
            ->authorizationTooltip()
            ->authorizationMessage(fn (Institution $record): ?string => match (true) {
                $record->isPrimary() => __('institutions.delete.primary'),
                $record->hasDependents() => __('institutions.delete.dependents'),
                default => null,
            });
    }
}
