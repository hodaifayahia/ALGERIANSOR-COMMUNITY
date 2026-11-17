<?php

namespace App\Filament\Admin\Resources\Agreements\Tables;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Filament\Admin\Resources\Agreements\Schemas\AgreementForm;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\Agreement;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agreements registry (Phase 8 contract §8.2): primary agreement first, then the newest. Filters by status, type,
 * organisation, linked institution and expiry.
 */
class AgreementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['organization', 'institution', 'media']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('is_primary')->orderByDesc('id'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('agreements.fields.title'))
                    ->weight(FontWeight::Medium)
                    ->description(fn (Agreement $record): ?string => $record->reference)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['title'], $search))
                    ->wrap(),
                TextColumn::make('organization.name')
                    ->label(__('agreements.fields.organization'))
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('type')->visibleFrom('md')
                    ->label(__('agreements.fields.type'))
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('agreements.fields.status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('start_date')->visibleFrom('md')
                    ->label(__('agreements.fields.start_date'))
                    ->isoDate('LL')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('end_date')->visibleFrom('md')
                    ->label(__('agreements.fields.end_date'))
                    ->isoDate('LL')
                    ->placeholder('—')
                    ->color(fn (Agreement $record): ?string => $record->isExpired() ? 'danger' : null)
                    ->sortable(),
                IconColumn::make('is_primary')->visibleFrom('md')
                    ->label(__('agreements.fields.is_primary'))
                    ->boolean()
                    ->trueIcon(Heroicon::Star)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->falseColor('gray')
                    ->alignCenter(),
                IconColumn::make('has_document')->visibleFrom('md')
                    ->label(__('agreements.fields.document'))
                    ->state(fn (Agreement $record): bool => $record->hasDocument())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedPaperClip)
                    ->falseIcon(Heroicon::OutlinedMinus)
                    ->falseColor('gray')
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('agreements.fields.status'))
                    ->options(AgreementStatus::class),
                SelectFilter::make('type')
                    ->label(__('agreements.fields.type'))
                    ->options(AgreementType::class),
                SelectFilter::make('organization_id')
                    ->label(__('agreements.fields.organization'))
                    ->options(fn (): array => AgreementForm::organizationOptions())
                    ->searchable(),
                SelectFilter::make('institution_id')
                    ->label(__('agreements.fields.institution'))
                    ->options(fn (): array => AgreementForm::institutionOptions())
                    ->searchable(),
                Filter::make('expired')
                    ->label(__('agreements.filters.expired'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('end_date')->whereDate('end_date', '<', today())),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    AgreementResource::markPrimaryAction(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading(__('agreements.empty.heading'))
            ->emptyStateDescription(__('agreements.empty.description'));
    }
}
