<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Tables;

use App\Enums\OrganizationType;
use App\Enums\PartnershipInterest;
use App\Filament\Admin\Resources\PartnerApplications\Actions\PartnerApplicationActions;
use App\Models\PartnerApplication;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Partner applications, oldest first so the longest-waiting ones are reviewed first. No bulk action: each
 * application is reviewed on its own (PartnerApplicationPolicy refuses deleteAny, restoreAny and forceDeleteAny).
 */
class PartnerApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['reviewer', 'user', 'organization']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('created_at')->orderBy('id'))
            ->searchable(['organization_name', 'contact_name', 'contact_email'])
            ->searchPlaceholder(__('partners.applications.search_placeholder'))
            ->columns([
                TextColumn::make('organization_name')
                    ->label(__('models.attributes.organization_name'))
                    ->description(fn (PartnerApplication $record): string => $record->organization_type->getLabel())
                    ->weight(FontWeight::Medium)
                    ->wrap(),
                TextColumn::make('contact_name')
                    ->label(__('models.attributes.contact_name'))
                    ->description(fn (PartnerApplication $record): string => $record->contact_email),
                TextColumn::make('interests')
                    ->label(__('models.attributes.interests'))
                    ->state(fn (PartnerApplication $record): array => $record->interests
                        ->map(fn (PartnershipInterest $interest): string => $interest->getLabel())
                        ->values()
                        ->all())
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('models.attributes.status'))
                    ->badge(),
                TextColumn::make('created_at')
                    ->label(__('partners.applications.fields.submitted_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label(__('models.attributes.reviewed_at'))
                    ->isoDate('LL')
                    ->placeholder(__('partners.common.not_set'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reviewer_name')
                    ->label(__('models.attributes.reviewed_by'))
                    ->state(fn (PartnerApplication $record): ?string => $record->reviewer?->display_name)
                    ->placeholder(__('partners.common.not_set'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('organization_type')
                    ->label(__('models.attributes.organization_type'))
                    ->options(OrganizationType::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    PartnerApplicationActions::approve(),
                    PartnerApplicationActions::reject(),
                    PartnerApplicationActions::resendInvitation(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->label(__('partners.common.more_actions'))
                    ->tooltip(__('partners.common.more_actions')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInboxArrowDown)
            ->emptyStateHeading(__('partners.applications.empty_state.heading'))
            ->emptyStateDescription(__('partners.applications.empty_state.description'));
    }
}
