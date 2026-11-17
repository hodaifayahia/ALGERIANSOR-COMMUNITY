<?php

namespace App\Filament\Admin\Resources\Newsletter\Schemas;

use App\Models\NewsletterIssue;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * The send log of an issue (counts only, Law 18-07) and its content.
 */
class NewsletterIssueInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('newsletter.form.sections.log'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->columns(['default' => 2, 'lg' => 4])
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('models.attributes.newsletter_issue_status'))
                            ->badge(),
                        TextEntry::make('locale')
                            ->label(__('models.attributes.locale'))
                            ->badge(),
                        TextEntry::make('recipients_count')
                            ->label(__('models.attributes.recipients_count'))
                            ->numeric(),
                        TextEntry::make('sent_count')
                            ->label(__('models.attributes.sent_count'))
                            ->numeric()
                            ->color('success'),
                        TextEntry::make('failed_count')
                            ->label(__('models.attributes.failed_count'))
                            ->numeric()
                            ->color(fn (NewsletterIssue $record): string => $record->failed_count > 0 ? 'danger' : 'gray'),
                        TextEntry::make('sender.name')
                            ->label(__('newsletter.form.sent_by'))
                            ->placeholder('—'),
                        TextEntry::make('started_at')
                            ->label(__('models.attributes.started_at'))
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('finished_at')
                            ->label(__('models.attributes.finished_at'))
                            ->dateTime()
                            ->placeholder('—'),
                    ]),
                Section::make(__('newsletter.form.sections.content'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        TextEntry::make('subject')
                            ->label(__('models.attributes.subject')),
                        TextEntry::make('body')
                            ->label(__('models.attributes.body'))
                            ->state(fn (NewsletterIssue $record): HtmlString => new HtmlString($record->body))
                            ->html(),
                    ]),
            ]);
    }
}
