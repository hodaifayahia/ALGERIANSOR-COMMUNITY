<?php

namespace App\Filament\Admin\Resources\Spaces\RelationManagers;

use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\ModerationService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use LogicException;

/**
 * Posts of a space for administrators holding Moderate:Post (Phase 4 contract §8.3), hidden and removed ones
 * included: the content in a modal (sanitised body only), then hide, unhide, remove and restore through
 * ModerationService, which audits each event and resolves the open reports of the post (ADR P4-H). Read-only
 * otherwise: administrators never write in a member's name.
 */
class PostsRelationManager extends RelationManager
{
    protected static string $relationship = 'posts';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('community-admin.posts.title');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.post.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.post.plural');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['author', 'space']))
            ->defaultSort('created_at', 'desc')
            ->recordTitle(fn (Post $record): string => self::postTitle($record))
            ->columns([
                TextColumn::make('type')
                    ->label(__('models.attributes.post_type'))
                    ->badge(),
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->state(fn (Post $record): string => self::postTitle($record))
                    ->searchable(['title', 'body'])
                    ->wrap(),
                TextColumn::make('author')
                    ->label(__('community-admin.posts.fields.author'))
                    ->state(fn (Post $record): ?string => $record->author?->display_name)
                    ->placeholder(__('community.common.deleted_member')),
                IconColumn::make('hidden_at')
                    ->label(__('community-admin.posts.fields.hidden'))
                    ->state(fn (Post $record): bool => $record->isHidden())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedEyeSlash)
                    ->falseIcon(Heroicon::OutlinedEye)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label(__('models.attributes.created_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label(__('community-admin.posts.fields.removed_at'))
                    ->since()
                    ->isoDateTimeTooltip()
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('models.attributes.post_type'))
                    ->options(PostType::class),
                TernaryFilter::make('hidden_at')
                    ->label(__('community-admin.posts.fields.hidden'))
                    ->nullable(),
                TrashedFilter::make()
                    ->default(true),
            ])
            ->recordActions([
                $this->viewContentAction(),
                ActionGroup::make([
                    $this->hideAction(),
                    $this->unhideAction(),
                    $this->removeAction(),
                    $this->restoreAction(),
                ])
                    ->label(__('community-admin.table.more_actions'))
                    ->tooltip(__('community-admin.table.more_actions')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->emptyStateHeading(__('community-admin.posts.empty_heading'))
            ->emptyStateDescription(__('community-admin.posts.empty_description'));
    }

    protected function viewContentAction(): Action
    {
        return Action::make('viewContent')
            ->label(__('community-admin.posts.actions.view'))
            ->icon(Heroicon::OutlinedEye)
            ->iconButton()
            ->color('gray')
            ->authorize('view')
            ->modalHeading(fn (Post $record): string => self::postTitle($record))
            ->modalContent(fn (Post $record): Htmlable => self::postContent($record))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('community-admin.posts.actions.close'));
    }

    protected function hideAction(): Action
    {
        return Action::make('hide')
            ->label(__('community-admin.posts.actions.hide'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->authorize('hide')
            ->visible(fn (Post $record): bool => ! $record->trashed() && ! $record->isHidden())
            ->modalDescription(__('community-admin.posts.actions.hide_description'))
            ->schema([self::noteField()])
            ->action(fn (Post $record, array $data): bool => $this->attempt(
                fn (ModerationService $moderation, User $actor) => $moderation->hide($actor, $record, self::note($data)),
                'community-admin.posts.notifications.hidden',
            ));
    }

    protected function unhideAction(): Action
    {
        return Action::make('unhide')
            ->label(__('community-admin.posts.actions.unhide'))
            ->icon(Heroicon::OutlinedEye)
            ->authorize('unhide')
            ->visible(fn (Post $record): bool => ! $record->trashed() && $record->isHidden())
            ->requiresConfirmation()
            ->modalDescription(__('community-admin.posts.actions.unhide_description'))
            ->action(fn (Post $record): bool => $this->attempt(
                fn (ModerationService $moderation, User $actor) => $moderation->unhide($actor, $record),
                'community-admin.posts.notifications.unhidden',
            ));
    }

    protected function removeAction(): Action
    {
        return Action::make('remove')
            ->label(__('community-admin.posts.actions.remove'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize('delete')
            ->visible(fn (Post $record): bool => ! $record->trashed())
            ->modalDescription(__('community-admin.posts.actions.remove_description'))
            ->schema([self::noteField()])
            ->action(fn (Post $record, array $data): bool => $this->attempt(
                fn (ModerationService $moderation, User $actor) => $moderation->remove($actor, $record, self::note($data)),
                'community-admin.posts.notifications.removed',
            ));
    }

    protected function restoreAction(): Action
    {
        return Action::make('restore')
            ->label(__('community-admin.posts.actions.restore'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->authorize('restore')
            ->visible(fn (Post $record): bool => $record->trashed())
            ->requiresConfirmation()
            ->action(fn (Post $record): bool => $this->attempt(
                fn (ModerationService $moderation, User $actor) => $moderation->restore($actor, $record),
                'community-admin.posts.notifications.restored',
            ));
    }

    /**
     * @param  Closure(ModerationService, User): void  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write(app(ModerationService::class), $this->actor());
        } catch (CommunityException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return false;
        }

        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected static function noteField(): Textarea
    {
        return Textarea::make('note')
            ->label(__('community-admin.posts.fields.note'))
            ->helperText(__('community-admin.posts.fields.note_help'))
            ->rows(3)
            ->maxLength(500);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function note(array $data): ?string
    {
        $note = trim((string) ($data['note'] ?? ''));

        return $note !== '' ? $note : null;
    }

    protected static function postTitle(Post $record): string
    {
        if (filled($record->title)) {
            return (string) $record->title;
        }

        $excerpt = $record->excerpt(80);

        return $excerpt !== '' ? $excerpt : __('community-admin.posts.untitled');
    }

    /**
     * The post as members read it: the sanitised body (never the raw column) and the escaped link.
     */
    protected static function postContent(Post $record): Htmlable
    {
        $html = '<div class="fi-prose">'.$record->safeBody().'</div>';

        if (filled($record->link_url) && preg_match('#^https?://#i', (string) $record->link_url) === 1) {
            $html .= '<p class="mt-4 text-sm" dir="ltr"><a href="'.e((string) $record->link_url).'" target="_blank" rel="nofollow ugc noopener noreferrer" class="text-primary-600 underline">'
                .e((string) $record->link_url).'</a></p>';
        }

        if (blank($record->body) && blank($record->link_url)) {
            $html = '<p class="text-sm text-gray-500">'.e(__('community-admin.posts.no_body')).'</p>';
        }

        return new HtmlString($html);
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Post moderation needs an authenticated administrator.');
        }

        return $user;
    }
}
