<?php

namespace App\Filament\Admin\Resources\Newsletter\Tables;

use App\Enums\Locale;
use App\Enums\NewsletterIssueStatus;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Newsletter issues, newest first: subject, language, status and the send counts (recipients, sent, failed).
 */
class NewsletterIssuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('subject')
                    ->label(__('models.attributes.subject'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('locale')->visibleFrom('md')
                    ->label(__('models.attributes.locale'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('models.attributes.newsletter_issue_status'))
                    ->badge(),
                TextColumn::make('recipients_count')->visibleFrom('md')
                    ->label(__('models.attributes.recipients_count'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('sent_count')->visibleFrom('md')
                    ->label(__('models.attributes.sent_count'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('failed_count')->visibleFrom('md')
                    ->label(__('models.attributes.failed_count'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('finished_at')->visibleFrom('md')
                    ->label(__('models.attributes.finished_at'))
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.newsletter_issue_status'))
                    ->options(NewsletterIssueStatus::class),
                SelectFilter::make('locale')
                    ->label(__('models.attributes.locale'))
                    ->options(Locale::class),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedEnvelope);
    }
}
