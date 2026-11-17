<?php

namespace App\Filament\Admin\Resources\ContentReports\Tables;

use App\Enums\ConversationType;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Filament\Admin\Resources\ContentReports\Actions\ContentReportActions;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Message;
use App\Models\Post;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The reports queue (Phase 4 contract §8.3): one row per report, open reports first by default, with the reported item
 * (type, excerpt, space), the reason, the reporter and how many open reports the item has in all. The record actions
 * resolve every open report of the item at once (ContentReportActions).
 */
class ContentReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => self::withQueueData($query))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('target_type')
                    ->label(__('moderation.admin.fields.target_type'))
                    ->state(fn (ContentReport $record): string => self::typeLabel($record))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('excerpt')
                    ->label(__('moderation.admin.fields.excerpt'))
                    ->state(fn (ContentReport $record): string => self::excerpt($record))
                    ->description(fn (ContentReport $record): ?string => self::authorName($record))
                    ->limit(90)
                    ->wrap(),
                TextColumn::make('space')->visibleFrom('md')
                    ->label(__('models.attributes.space'))
                    ->state(fn (ContentReport $record): ?string => self::spaceName($record))
                    ->placeholder(__('moderation.admin.fields.none'))
                    ->toggleable(),
                InstitutionFields::column(),
                TextColumn::make('reason')
                    ->label(__('models.attributes.reason'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('reporter')->visibleFrom('md')
                    ->label(__('models.attributes.reporter'))
                    ->state(fn (ContentReport $record): ?string => $record->reporter?->display_name)
                    ->placeholder(__('community.common.deleted_member'))
                    ->toggleable(),
                TextColumn::make('target_open_reports')->visibleFrom('md')
                    ->label(__('moderation.admin.fields.open_reports'))
                    ->numeric()
                    ->badge()
                    ->color(fn (mixed $state): string => (int) $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('status')
                    ->label(__('moderation.admin.fields.status'))
                    ->badge(),
                TextColumn::make('created_at')->visibleFrom('md')
                    ->label(__('moderation.admin.fields.reported_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('moderation.admin.fields.status'))
                    ->options(ReportStatus::class)
                    ->default(ReportStatus::Open->value),
                SelectFilter::make('reason')
                    ->label(__('models.attributes.reason'))
                    ->options(ReportReason::class),
                SelectFilter::make('target_type')
                    ->label(__('moderation.admin.fields.target_type'))
                    ->options([
                        'post' => __('models.post.singular'),
                        'comment' => __('models.comment.singular'),
                        'message' => __('models.message.singular'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $class = match ($data['value'] ?? null) {
                            'post' => Post::class,
                            'comment' => Comment::class,
                            'message' => Message::class,
                            default => null,
                        };

                        return $class === null ? $query : $query->where('reportable_type', (new $class)->getMorphClass());
                    }),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make(ContentReportActions::all())
                    ->label(__('moderation.admin.actions.more'))
                    ->tooltip(__('moderation.admin.actions.more')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedFlag)
            ->emptyStateHeading(__('moderation.admin.empty_state.heading'))
            ->emptyStateDescription(__('moderation.admin.empty_state.description'));
    }

    /**
     * Eager loads (reporter, institution, the reported item with its space and author) and the item's open report count.
     *
     * @param  Builder<ContentReport>  $query
     * @return Builder<ContentReport>
     */
    public static function withQueueData(Builder $query): Builder
    {
        return $query
            ->with([
                'reporter',
                'institution',
                'reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                    Post::class => ['space', 'author'],
                    Comment::class => ['post.space', 'author'],
                    Message::class => ['sender', 'conversation'],
                ]),
            ])
            ->select('content_reports.*')
            ->selectSub(
                ContentReport::withoutInstitutionScope()
                    ->from('content_reports', 'target_reports')
                    ->selectRaw('count(*)')
                    ->whereColumn('target_reports.reportable_type', 'content_reports.reportable_type')
                    ->whereColumn('target_reports.reportable_id', 'content_reports.reportable_id')
                    ->where('target_reports.status', ReportStatus::Open->value),
                'target_open_reports',
            );
    }

    public static function typeLabel(ContentReport $record): string
    {
        if ($record->reportable_type === (new Message)->getMorphClass()) {
            return __('models.message.singular');
        }

        return __(ContentReportActions::target($record) instanceof Comment || $record->reportable_type === (new Comment)->getMorphClass()
            ? 'models.comment.singular'
            : 'models.post.singular');
    }

    /**
     * The author of the reported post or comment, or the sender of the reported message.
     */
    public static function authorName(ContentReport $record): ?string
    {
        $message = ContentReportActions::message($record);

        return $message !== null ? $message->sender?->display_name : ContentReportActions::target($record)?->author?->display_name;
    }

    /**
     * Where a reported message was sent (ADR P56-E: the group's name, never the conversation itself).
     */
    public static function conversationName(ContentReport $record): ?string
    {
        $conversation = ContentReportActions::message($record)?->conversation;

        if ($conversation === null) {
            return null;
        }

        return $conversation->isGroup() ? (string) $conversation->title : ConversationType::Direct->getLabel();
    }

    public static function excerpt(ContentReport $record): string
    {
        $message = ContentReportActions::message($record);

        if ($message !== null) {
            return $message->excerpt(140);
        }

        $target = ContentReportActions::target($record);

        if ($target === null) {
            return __('moderation.admin.fields.target_missing');
        }

        return $target->excerpt(140);
    }

    public static function spaceName(ContentReport $record): ?string
    {
        $target = ContentReportActions::target($record);
        $post = $target instanceof Comment ? $target->post : $target;

        return $post?->space?->name;
    }
}
