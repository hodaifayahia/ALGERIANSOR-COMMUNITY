<?php

namespace App\Filament\Admin\Resources\Spaces\Tables;

use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Space;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Spaces and clubs of the view (institution scope): name, kind, access, institution (all-institutions view), owner,
 * active members, posts and creation date. Deleted spaces are reached through the trashed filter; the bulk deletion
 * authorises each space.
 */
class SpacesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('institution')
                ->with(['memberships' => fn (Relation $memberships): Relation => $memberships
                    ->where('role', SpaceRole::Owner->value)
                    ->where('status', SpaceMemberStatus::Active->value)
                    ->with('user')])
                ->withCount(['activeMemberships', 'posts']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('models.attributes.name'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('kind')->visibleFrom('md')
                    ->label(__('models.attributes.space_kind'))
                    ->badge(),
                TextColumn::make('access')
                    ->label(__('models.attributes.space_access'))
                    ->badge(),
                InstitutionFields::column(),
                TextColumn::make('owner')->visibleFrom('md')
                    ->label(__('models.attributes.owner'))
                    ->state(fn (Space $record): ?string => $record->memberships->first()?->user?->display_name)
                    ->placeholder(__('community-admin.table.no_owner')),
                TextColumn::make('active_memberships_count')->visibleFrom('md')
                    ->label(__('models.attributes.members_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('posts_count')->visibleFrom('md')
                    ->label(__('community-admin.table.posts'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('created_at')->visibleFrom('md')
                    ->label(__('models.attributes.created_at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label(__('models.attributes.deleted_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label(__('models.attributes.space_kind'))
                    ->options(SpaceKind::class),
                SelectFilter::make('access')
                    ->label(__('models.attributes.space_access'))
                    ->options(SpaceAccess::class),
                InstitutionFields::filter(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->label(__('community-admin.table.more_actions'))
                    ->tooltip(__('community-admin.table.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading(__('community-admin.empty_state.heading'))
            ->emptyStateDescription(__('community-admin.empty_state.description'));
    }
}
