<?php

namespace App\Filament\Admin\Resources\NewsletterSubscribers\Tables;

use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Newsletter subscribers, newest first, filterable by status and language. Deleting an address is final (there is no
 * trash: unsubscribing deletes the row too).
 */
class NewsletterSubscribersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->searchable(['email'])
            ->searchPlaceholder(__('engagement.admin.newsletter_subscribers.search_placeholder'))
            ->columns([
                TextColumn::make('email')
                    ->label(__('models.attributes.email'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->copyable(),
                TextColumn::make('locale')
                    ->label(__('engagement.admin.newsletter_subscribers.fields.locale'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label(__('engagement.admin.common.status'))
                    ->badge(),
                TextColumn::make('source')
                    ->label(__('models.attributes.source'))
                    ->placeholder(__('engagement.admin.common.not_set'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('confirmed_at')
                    ->label(__('models.attributes.confirmed_at'))
                    ->isoDate('LL')
                    ->placeholder(__('engagement.admin.common.not_set'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('engagement.admin.newsletter_subscribers.fields.subscribed_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('engagement.admin.common.status'))
                    ->options(NewsletterSubscriptionStatus::class),
                SelectFilter::make('locale')
                    ->label(__('engagement.admin.newsletter_subscribers.fields.locale'))
                    ->options(Locale::class),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading(__('engagement.admin.newsletter_subscribers.empty_state.heading'))
            ->emptyStateDescription(__('engagement.admin.newsletter_subscribers.empty_state.description'));
    }
}
