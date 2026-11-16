<?php

namespace App\Filament\Admin\Resources\Organizations\Tables;

use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\Organization;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Partner organisations, in the order of the public site (order, then creation). Searchable in every language.
 */
class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media')->withCount('members'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                ImageColumn::make('logo')
                    ->label(__('models.attributes.logo'))
                    ->state(fn (Organization $record): ?string => $record->logoUrl())
                    ->imageSize(40)
                    ->toggleable(),
                TextColumn::make('name')
                    ->label(__('partners.organizations.fields.name'))
                    ->description(fn (Organization $record): ?string => filled($record->short_name) ? $record->short_name : null)
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name', 'short_name'], $search))
                    ->wrap(),
                TextColumn::make('type')
                    ->label(__('models.attributes.type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('tier')
                    ->label(__('models.attributes.tier'))
                    ->badge()
                    ->placeholder(__('partners.organizations.fields.no_tier'))
                    ->sortable(),
                TextColumn::make('members_count')
                    ->label(__('partners.organizations.fields.members_count'))
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('models.attributes.is_active'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('is_public')
                    ->label(__('models.attributes.is_public'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                TextColumn::make('partnership_started_at')
                    ->label(__('models.attributes.partnership_started_at'))
                    ->isoDate('LL')
                    ->sortable()
                    ->toggleable(),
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
                SelectFilter::make('type')
                    ->label(__('models.attributes.type'))
                    ->options(OrganizationType::class),
                SelectFilter::make('tier')
                    ->label(__('models.attributes.tier'))
                    ->options(PartnerTier::class),
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
                TernaryFilter::make('is_public')
                    ->label(__('models.attributes.is_public')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    DeleteAction::make()
                        ->modalDescription(__('partners.organizations.delete_description')),
                    RestoreAction::make(),
                    ForceDeleteAction::make()
                        ->modalDescription(__('partners.organizations.force_delete_description')),
                ])
                    ->label(__('partners.common.more_actions'))
                    ->tooltip(__('partners.common.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading(__('partners.organizations.empty_state.heading'))
            ->emptyStateDescription(__('partners.organizations.empty_state.description'));
    }
}
