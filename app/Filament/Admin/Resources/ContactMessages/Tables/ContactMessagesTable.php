<?php

namespace App\Filament\Admin\Resources\ContactMessages\Tables;

use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Filament\Admin\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Models\ContactMessage;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The contact inbox, newest first, filterable by status and topic. The message text is shown on the record page only.
 */
class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['assignee']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->searchable(['name', 'email', 'subject'])
            ->searchPlaceholder(__('engagement.admin.contact_messages.search_placeholder'))
            ->columns([
                TextColumn::make('subject')
                    ->label(__('models.attributes.subject'))
                    ->description(fn (ContactMessage $record): string => $record->name.' · '.$record->email)
                    ->weight(fn (ContactMessage $record): FontWeight => $record->status === ContactMessageStatus::New ? FontWeight::Bold : FontWeight::Medium)
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('category')
                    ->label(__('models.attributes.category'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label(__('engagement.admin.common.status'))
                    ->badge(),
                TextColumn::make('assignee_name')
                    ->label(__('models.attributes.assigned_to'))
                    ->state(fn (ContactMessage $record): ?string => $record->assignee?->display_name)
                    ->placeholder(__('engagement.admin.common.not_set'))
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('engagement.admin.contact_messages.fields.received_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('engagement.admin.common.status'))
                    ->options(ContactMessageStatus::class),
                SelectFilter::make('category')
                    ->label(__('models.attributes.category'))
                    ->options(ContactCategory::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make([
                    ...ContactMessageActions::statuses(),
                    ContactMessageActions::assignToMe(),
                    ContactMessageActions::note(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ContactMessageActions::forceDelete(),
                ])
                    ->label(__('engagement.admin.common.more_actions'))
                    ->tooltip(__('engagement.admin.common.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ContactMessageActions::forceDeleteBulk(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedEnvelope)
            ->emptyStateHeading(__('engagement.admin.contact_messages.empty_state.heading'))
            ->emptyStateDescription(__('engagement.admin.contact_messages.empty_state.description'));
    }
}
