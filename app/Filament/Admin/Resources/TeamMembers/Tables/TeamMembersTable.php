<?php

namespace App\Filament\Admin\Resources\TeamMembers\Tables;

use App\Enums\TeamGroup;
use App\Filament\Admin\Resources\TeamMembers\Actions\WithdrawTeamMemberConsentAction;
use App\Models\TeamMember;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Team members in the public order (group, then order). Drag and drop reorders them; reordering writes `sort_order`
 * without model events, so it bumps the public content version itself.
 */
class TeamMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort(fn (Builder $query): Builder => self::publicOrder($query))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentVersion::bump();
            })
            ->columns([
                ImageColumn::make('photo')
                    ->label(__('models.attributes.photo'))
                    ->state(fn (TeamMember $record): ?string => self::photoUrl($record))
                    ->circular()
                    ->imageSize(40),
                TextColumn::make('name_ar')
                    ->label(__('models.attributes.name'))
                    ->description(fn (TeamMember $record): string => $record->name_latin)
                    ->weight(FontWeight::Medium)
                    ->searchable(['name_ar', 'name_latin'])
                    ->wrap(),
                TextColumn::make('role')
                    ->label(__('site-content.team.fields.role'))
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('group')
                    ->label(__('models.attributes.group'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('photo_consent_at')
                    ->label(__('models.attributes.photo_consent_at'))
                    ->state(fn (TeamMember $record): bool => $record->photo_consent_at !== null)
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                IconColumn::make('is_published')
                    ->label(__('models.attributes.is_published'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label(__('models.attributes.group'))
                    ->options(TeamGroup::class),
                TernaryFilter::make('is_published')
                    ->label(__('models.attributes.is_published')),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    WithdrawTeamMemberConsentAction::make(),
                    DeleteAction::make(),
                ])
                    ->label(__('site-content.common.more_actions'))
                    ->tooltip(__('site-content.common.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading(__('site-content.team.empty_state.heading'))
            ->emptyStateDescription(__('site-content.team.empty_state.description'));
    }

    /**
     * @param  Builder<TeamMember>  $query
     * @return Builder<TeamMember>
     */
    protected static function publicOrder(Builder $query): Builder
    {
        return $query->ordered();
    }

    protected static function photoUrl(TeamMember $record): ?string
    {
        $media = $record->getFirstMedia(TeamMember::PHOTO_COLLECTION);

        return $media !== null && $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : null;
    }
}
