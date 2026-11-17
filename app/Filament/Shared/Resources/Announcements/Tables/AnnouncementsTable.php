<?php

namespace App\Filament\Shared\Resources\Announcements\Tables;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Announcement;
use App\Support\Announcements\AnnouncementTargeting;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Table of AnnouncementResource (Phases 5-6 contract §8.2): title, priority, audience, institution (while every
 * institution is listed), publication and expiry, status (scheduled / active / expired) and acknowledgements over the
 * audience for the announcements that ask for them.
 */
class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('institution')
                ->withCount(['reads as acknowledged_count' => fn (Builder $query) => $query->whereNotNull('acknowledged_at')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('priority')->visibleFrom('md')
                    ->label(__('models.attributes.priority'))
                    ->badge(),
                TextColumn::make('audience')->visibleFrom('md')
                    ->label(__('models.attributes.audience'))
                    ->badge()
                    ->color('gray'),
                InstitutionFields::column('announcements.admin.national'),
                TextColumn::make('publish_at')->visibleFrom('md')
                    ->label(__('models.attributes.publish_at'))
                    ->dateTime()
                    ->placeholder(__('announcements.admin.columns.immediately'))
                    ->sortable(),
                TextColumn::make('expires_at')->visibleFrom('md')
                    ->label(__('models.attributes.expires_at'))
                    ->dateTime()
                    ->placeholder(__('admin.common.not_set'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('announcements.admin.columns.status'))
                    ->state(fn (Announcement $record): string => self::status($record))
                    ->formatStateUsing(fn (string $state): string => __('announcements.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    })
                    ->badge(),
                TextColumn::make('acknowledged')->visibleFrom('md')
                    ->label(__('announcements.admin.columns.acknowledged'))
                    ->state(fn (Announcement $record): ?string => $record->requires_acknowledgement
                        ? __('announcements.admin.columns.acknowledged_of', [
                            'count' => (int) $record->getAttribute('acknowledged_count'),
                            'total' => app(AnnouncementTargeting::class)->audienceQuery($record)->count(),
                        ])
                        : null)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('priority')
                    ->label(__('models.attributes.priority'))
                    ->options(AnnouncementPriority::class),
                SelectFilter::make('audience')
                    ->label(__('models.attributes.audience'))
                    ->options(AnnouncementAudience::class),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->emptyStateHeading(__('announcements.admin.empty'));
    }

    /**
     * `scheduled`, `active` or `expired`.
     */
    public static function status(Announcement $announcement): string
    {
        if ($announcement->publish_at?->isFuture()) {
            return 'scheduled';
        }

        return $announcement->expires_at !== null && ! $announcement->expires_at->isFuture() ? 'expired' : 'active';
    }
}
