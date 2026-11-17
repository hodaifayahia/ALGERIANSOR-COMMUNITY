<?php

namespace App\Filament\Admin\Resources\ContentReports\Schemas;

use App\Filament\Admin\Resources\ContentReports\Actions\ContentReportActions;
use App\Filament\Admin\Resources\ContentReports\Tables\ContentReportsTable;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * A report with the reported item (Phase 4 contract §8.3): the item's text (sanitised again, `safeBody()`), author,
 * space and state, then every report the item received, newest first.
 */
class ContentReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('moderation.admin.sections.target'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('target_type')
                            ->label(__('moderation.admin.fields.target_type'))
                            ->state(fn (ContentReport $record): string => ContentReportsTable::typeLabel($record))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('target_title')
                            ->label(__('models.attributes.title'))
                            ->state(fn (ContentReport $record): ?string => ($target = ContentReportActions::target($record)) instanceof Post ? $target->title : null)
                            ->visible(fn (ContentReport $record): bool => filled(($target = ContentReportActions::target($record)) instanceof Post ? $target->title : null)),
                        TextEntry::make('target_body')
                            ->label(__('models.attributes.body'))
                            ->state(fn (ContentReport $record): ?string => (ContentReportActions::message($record) ?? ContentReportActions::target($record))?->safeBody())
                            ->html()
                            ->placeholder(__('moderation.admin.fields.target_missing'))
                            ->extraAttributes(['class' => 'prose prose-sm max-w-none dark:prose-invert']),
                        TextEntry::make('target_state')
                            ->label(__('moderation.admin.fields.target_state'))
                            ->state(fn (ContentReport $record): string => self::state($record))
                            ->badge()
                            ->color(fn (ContentReport $record): string => self::state($record) === __('moderation.admin.states.visible') ? 'success' : 'warning'),
                    ]),
                Section::make(__('moderation.admin.sections.context'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('target_author')
                            ->label(__('moderation.admin.fields.author'))
                            ->state(fn (ContentReport $record): ?string => ContentReportsTable::authorName($record))
                            ->placeholder(__('community.common.deleted_member')),
                        TextEntry::make('target_space')
                            ->label(__('models.attributes.space'))
                            ->state(fn (ContentReport $record): ?string => ContentReportsTable::spaceName($record))
                            ->visible(fn (ContentReport $record): bool => ContentReportActions::message($record) === null)
                            ->placeholder(__('moderation.admin.fields.none')),
                        TextEntry::make('target_conversation')
                            ->label(__('moderation.admin.fields.conversation'))
                            ->state(fn (ContentReport $record): ?string => ContentReportsTable::conversationName($record))
                            ->visible(fn (ContentReport $record): bool => ContentReportActions::message($record) !== null)
                            ->placeholder(__('moderation.admin.fields.none')),
                        TextEntry::make('target_created_at')
                            ->label(__('moderation.admin.fields.published_at'))
                            ->state(fn (ContentReport $record): mixed => (ContentReportActions::message($record) ?? ContentReportActions::target($record))?->created_at)
                            ->isoDateTime('LLL')
                            ->placeholder(__('moderation.admin.fields.none')),
                    ]),
                Section::make(__('moderation.admin.sections.reports'))
                    ->icon(Heroicon::OutlinedFlag)
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('target_reports')
                            ->hiddenLabel()
                            ->state(fn (ContentReport $record): Collection => self::reportsOfTarget($record))
                            ->columns(['default' => 1, 'md' => 4])
                            ->schema([
                                TextEntry::make('reason')
                                    ->label(__('models.attributes.reason'))
                                    ->badge()
                                    ->color('gray'),
                                TextEntry::make('reporter.display_name')
                                    ->label(__('models.attributes.reporter'))
                                    ->placeholder(__('community.common.deleted_member')),
                                TextEntry::make('status')
                                    ->label(__('moderation.admin.fields.status'))
                                    ->badge(),
                                TextEntry::make('created_at')
                                    ->label(__('moderation.admin.fields.reported_at'))
                                    ->isoDateTime('LLL'),
                                TextEntry::make('details')
                                    ->label(__('models.attributes.details'))
                                    ->placeholder(__('moderation.admin.fields.none'))
                                    ->extraAttributes(['class' => 'whitespace-pre-line'])
                                    ->columnSpanFull(),
                                TextEntry::make('resolution_note')
                                    ->label(__('models.attributes.resolution_note'))
                                    ->visible(fn (ContentReport $record): bool => filled($record->resolution_note))
                                    ->extraAttributes(['class' => 'whitespace-pre-line'])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Every report of the same item (this one included), newest first.
     *
     * @return Collection<int, ContentReport>
     */
    public static function reportsOfTarget(ContentReport $record): Collection
    {
        return ContentReport::query()
            ->where('reportable_type', $record->reportable_type)
            ->where('reportable_id', $record->reportable_id)
            ->with('reporter')
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->toBase();
    }

    private static function state(ContentReport $record): string
    {
        $message = ContentReportActions::message($record);

        if ($message !== null) {
            return $message->trashed() ? __('moderation.admin.states.removed') : __('moderation.admin.states.visible');
        }

        $target = ContentReportActions::target($record);

        return match (true) {
            ! $target instanceof Post && ! $target instanceof Comment => __('moderation.admin.states.missing'),
            $target->trashed() => __('moderation.admin.states.removed'),
            $target->hidden_at !== null && $target->hidden_by === null => __('moderation.admin.states.auto_hidden'),
            $target->hidden_at !== null => __('moderation.admin.states.hidden'),
            default => __('moderation.admin.states.visible'),
        };
    }
}
