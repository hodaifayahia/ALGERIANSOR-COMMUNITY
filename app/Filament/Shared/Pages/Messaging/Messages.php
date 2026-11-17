<?php

namespace App\Filament\Shared\Pages\Messaging;

use App\Enums\ConversationType;
use App\Enums\ReportReason;
use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Settings\MessagingSettings;
use App\Support\Messaging\BlockService;
use App\Support\Messaging\ConversationQuery;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingAccess;
use App\Support\Messaging\MessagingException;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Messages (Phases 5-6 contract §8.1, ADR P56-C/D/E/F): conversation list and thread in the student, teacher and admin
 * panels for members who can use messaging. `?c=` holds the open conversation's UUID. The page polls every 10 seconds
 * while visible (list, thread and read position). Livewire arguments are never trusted: every method re-resolves its
 * conversation, message or member by UUID and the services authorise again.
 *
 * @property-read Schema $composerForm
 */
class Messages extends Page
{
    use CampusPage;

    /**
     * Pages of the thread loaded at most ("load older").
     */
    private const int MAX_PAGES = 20;

    protected static ?string $slug = 'messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleOvalLeftEllipsis;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.messaging.messages';

    #[Url]
    public string $c = '';

    public string $search = '';

    public int $pagesLoaded = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $composer = [];

    /**
     * Per-request caches (never sent to the browser).
     */
    protected ?Conversation $resolvedConversation = null;

    protected bool $conversationResolved = false;

    /**
     * @var array<string, Message>
     */
    protected array $threadMessages = [];

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! static::inPanel('student', 'teacher', 'admin')) {
            return false;
        }

        if (static::inPanel('admin') && ! $user->isAdministrator()) {
            return false;
        }

        return app(MessagingAccess::class)->canUseMessaging($user);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::inPanel('admin') ? NavigationGroup::Communication : null;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.messages');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = static::campusUser();

        if ($user === null) {
            return null;
        }

        $count = app(ConversationQuery::class)->unreadConversationCount($user);

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('messaging.badge_tooltip');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.messages');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->c !== '' && $this->conversation() === null) {
            $this->c = '';
        }

        $this->composerForm->fill();
    }

    public function composerForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('composer')
            ->components([
                Textarea::make('body')
                    ->hiddenLabel()
                    ->placeholder(__('messaging.composer.placeholder'))
                    ->rows(2)
                    ->maxLength((int) config('asr.messaging.body_max', 4000)),
                FileUpload::make('files')
                    ->hiddenLabel()
                    ->multiple()
                    ->storeFiles(false)
                    ->disk('local')
                    ->visibility('private')
                    ->maxFiles((int) config('asr.messaging.attachments_max_files', 4))
                    ->maxSize(MessagingSettings::attachmentMaxKb())
                    ->acceptedFileTypes(Message::attachmentMimeTypes())
                    ->helperText(__('messaging.composer.files_help', [
                        'count' => (int) config('asr.messaging.attachments_max_files', 4),
                        'kb' => MessagingSettings::attachmentMaxKb(),
                    ])),
            ]);
    }

    public function openConversation(string $uuid): void
    {
        $this->c = $uuid;
        $this->conversationResolved = false;
        $this->pagesLoaded = 1;
        $this->composerForm->fill();

        if ($this->conversation() === null) {
            $this->c = '';
        }
    }

    public function closeConversation(): void
    {
        $this->c = '';
        $this->conversationResolved = false;
        $this->pagesLoaded = 1;
    }

    public function loadOlder(): void
    {
        $this->pagesLoaded = min(self::MAX_PAGES, $this->pagesLoaded + 1);
    }

    public function send(): void
    {
        $conversation = $this->conversation();

        if ($conversation === null) {
            $this->refuse(__('messaging.errors.not_found'));

            return;
        }

        $state = $this->composerForm->getState();
        $files = array_values(array_filter((array) ($state['files'] ?? []), fn (mixed $file): bool => $file instanceof UploadedFile));
        $body = is_string($state['body'] ?? null) ? $state['body'] : null;

        $sent = $this->attempt(fn () => app(MessageService::class)->send($this->getMember(), $conversation, $body, $files));

        if ($sent) {
            $this->composerForm->fill();
        }
    }

    public function newConversationAction(): Action
    {
        return Action::make('newConversation')
            ->label(__('messaging.actions.new.label'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(__('messaging.actions.new.heading'))
            ->modalSubmitActionLabel(__('messaging.actions.new.submit'))
            ->modalWidth('lg')
            ->schema([
                ToggleButtons::make('type')
                    ->label(__('messaging.fields.type'))
                    ->options(ConversationType::class)
                    ->default(ConversationType::Direct->value)
                    ->inline()
                    ->live()
                    ->required(),
                $this->memberSelect('members')
                    ->maxItems(fn (Get $get): int => $this->isGroupType($get('type')) ? $this->groupCapacity() - 1 : 1),
                TextInput::make('title')
                    ->label(__('messaging.fields.title'))
                    ->visible(fn (Get $get): bool => $this->isGroupType($get('type')))
                    ->required(fn (Get $get): bool => $this->isGroupType($get('type')))
                    ->maxLength((int) config('asr.messaging.title_max', 120)),
            ])
            ->action(function (array $data): void {
                $member = $this->getMember();
                $members = $this->messageableMembers((array) ($data['members'] ?? []));

                if ($members->isEmpty() || $members->count() !== count((array) ($data['members'] ?? []))) {
                    $this->refuseAndHalt(__('messaging.errors.cannot_start'));
                }

                $conversation = $this->call(fn (): Conversation => $this->isGroupType($data['type'] ?? null)
                    ? app(ConversationService::class)->createGroup($member, (string) ($data['title'] ?? ''), $members)
                    : app(ConversationService::class)->startDirect($member, $members->firstOrFail()));

                $this->openConversation($conversation->uuid);
            });
    }

    public function renameConversationAction(): Action
    {
        return Action::make('renameConversation')
            ->label(__('messaging.actions.rename.label'))
            ->icon(Heroicon::OutlinedPencil)
            ->visible(fn (): bool => $this->canOnConversation('manage'))
            ->modalHeading(__('messaging.actions.rename.label'))
            ->fillForm(fn (): array => ['title' => $this->conversation()?->title])
            ->schema([
                TextInput::make('title')
                    ->label(__('messaging.fields.title'))
                    ->required()
                    ->maxLength((int) config('asr.messaging.title_max', 120)),
            ])
            ->action(function (array $data): void {
                $conversation = $this->conversationOrHalt();
                $this->call(fn () => app(ConversationService::class)->rename($this->getMember(), $conversation, (string) $data['title']));
                $this->notifySuccess('messaging.notifications.renamed');
            });
    }

    public function addParticipantsAction(): Action
    {
        return Action::make('addParticipants')
            ->label(__('messaging.actions.add.label'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => $this->canOnConversation('manage'))
            ->modalHeading(__('messaging.actions.add.label'))
            ->modalSubmitActionLabel(__('messaging.actions.add.submit'))
            ->schema([$this->memberSelect('members')->maxItems(fn (): int => $this->groupCapacity())])
            ->action(function (array $data): void {
                $conversation = $this->conversationOrHalt();
                $members = $this->messageableMembers((array) ($data['members'] ?? []));
                $count = $this->call(fn (): int => app(ConversationService::class)->addParticipants($this->getMember(), $conversation, $members));

                Notification::make()->success()->title(__('messaging.notifications.added', ['count' => $count]))->send();
            });
    }

    public function removeParticipantAction(): Action
    {
        return Action::make('removeParticipant')
            ->label(__('messaging.actions.remove.label'))
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('danger')
            ->iconButton()
            ->visible(fn (): bool => $this->canOnConversation('manage'))
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.remove.heading'))
            ->action(function (array $arguments): void {
                $conversation = $this->conversationOrHalt();
                $participant = $conversation->participants->first(fn ($row): bool => $row->user?->uuid === ($arguments['user'] ?? null));

                if ($participant?->user === null) {
                    $this->refuseAndHalt(__('messaging.errors.not_found'));
                }

                $this->call(fn () => app(ConversationService::class)->removeParticipant($this->getMember(), $conversation, $participant->user));
                $this->notifySuccess('messaging.notifications.removed');
            });
    }

    public function leaveConversationAction(): Action
    {
        return Action::make('leaveConversation')
            ->label(__('messaging.actions.leave.label'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('danger')
            ->visible(fn (): bool => $this->canOnConversation('leave'))
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.leave.heading'))
            ->modalDescription(__('messaging.actions.leave.description'))
            ->action(function (): void {
                $conversation = $this->conversationOrHalt();
                $this->call(fn () => app(ConversationService::class)->leave($this->getMember(), $conversation));
                $this->closeConversation();
                $this->notifySuccess('messaging.notifications.left');
            });
    }

    public function clearConversationAction(): Action
    {
        return Action::make('clearConversation')
            ->label(__('messaging.actions.clear.label'))
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->visible(fn (): bool => $this->conversation() !== null)
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.clear.heading'))
            ->modalDescription(__('messaging.actions.clear.description'))
            ->action(function (): void {
                $conversation = $this->conversationOrHalt();
                $this->call(fn () => app(ConversationService::class)->clearForMe($this->getMember(), $conversation));
                $this->pagesLoaded = 1;
                $this->notifySuccess('messaging.notifications.cleared');
            });
    }

    public function blockMemberAction(): Action
    {
        return Action::make('blockMember')
            ->label(__('messaging.actions.block.label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (): bool => ($other = $this->otherMember()) !== null && ! app(BlockService::class)->hasBlocked($this->getMember(), $other))
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.block.heading'))
            ->modalDescription(__('messaging.actions.block.description'))
            ->action(function (): void {
                $other = $this->otherMember() ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                $this->call(fn () => app(BlockService::class)->block($this->getMember(), $other));
                $this->notifySuccess('messaging.notifications.blocked');
            });
    }

    public function unblockMemberAction(): Action
    {
        return Action::make('unblockMember')
            ->label(__('messaging.actions.unblock.label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (): bool => ($other = $this->otherMember()) !== null && app(BlockService::class)->hasBlocked($this->getMember(), $other))
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.unblock.heading'))
            ->action(function (): void {
                $other = $this->otherMember() ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                app(BlockService::class)->unblock($this->getMember(), $other);
                $this->notifySuccess('messaging.notifications.unblocked');
            });
    }

    public function editMessageAction(): Action
    {
        return Action::make('editMessage')
            ->label(__('messaging.actions.edit.label'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (array $arguments): bool => $this->cachedMessage($arguments)?->isEditableBy($this->getMember()) ?? false)
            ->modalHeading(__('messaging.actions.edit.heading'))
            ->fillForm(fn (array $arguments): array => ['body' => $this->messageFromArguments($arguments)?->body])
            ->schema([
                Textarea::make('body')
                    ->label(__('messaging.fields.body'))
                    ->rows(4)
                    ->maxLength((int) config('asr.messaging.body_max', 4000)),
            ])
            ->action(function (array $data, array $arguments): void {
                $message = $this->messageFromArguments($arguments) ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                $this->call(fn () => app(MessageService::class)->edit($this->getMember(), $message, (string) ($data['body'] ?? '')));
                $this->notifySuccess('messaging.notifications.edited');
            });
    }

    public function deleteForMeAction(): Action
    {
        return Action::make('deleteForMe')
            ->label(__('messaging.actions.delete_for_me.label'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->visible(fn (array $arguments): bool => $this->cachedMessage($arguments) !== null)
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.delete_for_me.heading'))
            ->action(function (array $arguments): void {
                $message = $this->messageFromArguments($arguments) ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                $this->call(fn () => app(MessageService::class)->deleteForMe($this->getMember(), $message));
                $this->notifySuccess('messaging.notifications.deleted');
            });
    }

    public function deleteForEveryoneAction(): Action
    {
        return Action::make('deleteForEveryone')
            ->label(__('messaging.actions.delete_for_everyone.label'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (array $arguments): bool => ($message = $this->cachedMessage($arguments)) !== null
                && ! $message->trashed()
                && $message->user_id === (int) $this->getMember()->getKey())
            ->requiresConfirmation()
            ->modalHeading(__('messaging.actions.delete_for_everyone.heading'))
            ->modalDescription(__('messaging.actions.delete_for_everyone.description'))
            ->action(function (array $arguments): void {
                $message = $this->messageFromArguments($arguments) ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                $this->call(fn () => app(MessageService::class)->deleteForEveryone($this->getMember(), $message));
                $this->notifySuccess('messaging.notifications.deleted');
            });
    }

    public function reportMessageAction(): Action
    {
        return Action::make('reportMessage')
            ->label(__('messaging.actions.report.label'))
            ->icon(Heroicon::OutlinedFlag)
            ->visible(fn (array $arguments): bool => ($message = $this->cachedMessage($arguments)) !== null
                && ! $message->trashed()
                && $message->user_id !== (int) $this->getMember()->getKey())
            ->modalHeading(__('messaging.actions.report.heading'))
            ->modalDescription(__('messaging.actions.report.description'))
            ->modalSubmitActionLabel(__('messaging.actions.report.submit'))
            ->modalWidth('lg')
            ->schema([
                Radio::make('reason')
                    ->label(__('models.attributes.reason'))
                    ->options(ReportReason::class)
                    ->required(),
                Textarea::make('details')
                    ->label(__('messaging.fields.report_details'))
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data, array $arguments): void {
                $message = $this->messageFromArguments($arguments) ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
                $reason = $data['reason'] instanceof ReportReason ? $data['reason'] : ReportReason::from((string) $data['reason']);
                $details = is_string($data['details'] ?? null) ? $data['details'] : null;

                $this->call(fn () => app(MessageService::class)->report($this->getMember(), $message, $reason, $details));
                $this->notifySuccess('messaging.notifications.reported');
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $member = $this->getMember();
        $conversation = $this->conversation();
        $messages = new Collection;
        $hasOlder = false;
        $other = null;

        if ($conversation !== null) {
            app(ConversationService::class)->markRead($member, $conversation);
            [$messages, $hasOlder] = $this->loadThread($member, $conversation);
            $other = $this->otherMember();
        }

        return [
            'member' => $member,
            'conversations' => app(ConversationQuery::class)->inbox($member, $this->search)->limit(50)->get(),
            'conversation' => $conversation,
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'other' => $other,
            'canSend' => $conversation !== null && $member->can('send', $conversation),
            'canManage' => $conversation !== null && $member->can('manage', $conversation),
        ];
    }

    /**
     * The open conversation, through the scoped query, when the member is an active participant (memoised).
     */
    protected function conversation(): ?Conversation
    {
        if ($this->conversationResolved) {
            return $this->resolvedConversation;
        }

        $this->conversationResolved = true;
        $this->resolvedConversation = null;

        if (! Str::isUuid($this->c)) {
            return null;
        }

        $conversation = Conversation::query()
            ->with(['participants' => fn ($query) => $query->whereNull('left_at')->orderBy('joined_at'), 'participants.user', 'users'])
            ->where('uuid', $this->c)
            ->first();

        if ($conversation === null) {
            return null;
        }

        // Only active rows are loaded: a member who left has no row here, so `view` refuses them.
        return $this->resolvedConversation = $this->getMember()->can('view', $conversation) ? $conversation : null;
    }

    /**
     * The other member of an open 1:1 conversation.
     */
    protected function otherMember(): ?User
    {
        $conversation = $this->conversation();

        if ($conversation === null || ! $conversation->isDirect()) {
            return null;
        }

        $memberId = (int) $this->getMember()->getKey();

        return $conversation->users->first(fn (User $user): bool => (int) $user->getKey() !== $memberId);
    }

    /**
     * @return array{0: Collection<int, Message>, 1: bool}
     */
    protected function loadThread(User $member, Conversation $conversation): array
    {
        $query = app(ConversationQuery::class);
        $pageSize = max(1, (int) config('asr.messaging.page_size', 30));
        $messages = new Collection;
        $beforeId = null;
        $hasOlder = false;

        for ($page = 0; $page < $this->pagesLoaded; $page++) {
            $chunk = $query->thread($member, $conversation, $beforeId);
            $messages = $chunk->concat($messages);
            $hasOlder = $chunk->count() === $pageSize;

            if (! $hasOlder) {
                break;
            }

            $beforeId = (int) $chunk->first()?->getKey();
        }

        foreach ($messages as $message) {
            $message->setRelation('conversation', $conversation);
            $this->threadMessages[$message->uuid] = $message;
        }

        return [$messages->values(), $hasOlder];
    }

    /**
     * A message of the rendered thread (visibility checks of the per-message menu; no query).
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function cachedMessage(array $arguments): ?Message
    {
        $uuid = (string) ($arguments['message'] ?? '');

        return $this->threadMessages[$uuid] ?? $this->messageFromArguments($arguments);
    }

    /**
     * A message the member can view, by UUID (null otherwise).
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function messageFromArguments(array $arguments): ?Message
    {
        $uuid = (string) ($arguments['message'] ?? '');

        if (! Str::isUuid($uuid)) {
            return null;
        }

        $message = Message::withoutInstitutionScope()->withTrashed()->with('conversation')->where('uuid', $uuid)->first();

        if ($message === null || ! $this->getMember()->can('view', $message)) {
            return null;
        }

        return $this->threadMessages[$uuid] = $message;
    }

    /**
     * The member picker: members the viewer may start a conversation with (MessagingAccess), by UUID.
     */
    protected function memberSelect(string $name): Select
    {
        return Select::make($name)
            ->label(__('messaging.fields.members'))
            ->multiple()
            ->searchable()
            ->required()
            ->getSearchResultsUsing(fn (?string $search): array => $this->messageableQuery($search)
                ->limit(20)
                ->get()
                ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                ->all())
            ->getOptionLabelsUsing(fn (array $values): array => $this->messageableMembers($values)
                ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                ->all());
    }

    /**
     * @return Builder<User>
     */
    protected function messageableQuery(?string $search = null): Builder
    {
        $query = app(MessagingAccess::class)->messageableUsersQuery($this->getMember(), $search);
        $conversation = $this->conversation();

        if ($conversation !== null && $conversation->isGroup()) {
            $query->whereNotIn('users.id', $conversation->participants->pluck('user_id')->all());
        }

        return $query;
    }

    /**
     * @param  array<int, mixed>  $uuids
     * @return Collection<int, User>
     */
    protected function messageableMembers(array $uuids): Collection
    {
        $uuids = array_values(array_filter($uuids, fn (mixed $uuid): bool => is_string($uuid) && Str::isUuid($uuid)));

        if ($uuids === []) {
            return new Collection;
        }

        return app(MessagingAccess::class)
            ->messageableUsersQuery($this->getMember())
            ->whereIn('users.uuid', $uuids)
            ->limit($this->groupCapacity())
            ->get()
            ->toBase();
    }

    protected function canOnConversation(string $ability): bool
    {
        $conversation = $this->conversation();

        return $conversation !== null && $this->getMember()->can($ability, $conversation);
    }

    protected function conversationOrHalt(): Conversation
    {
        return $this->conversation() ?? $this->refuseAndHalt(__('messaging.errors.not_found'));
    }

    protected function isGroupType(mixed $type): bool
    {
        return ($type instanceof ConversationType ? $type : ConversationType::tryFrom((string) $type)) === ConversationType::Group;
    }

    protected function groupCapacity(): int
    {
        return max(2, (int) config('asr.messaging.group_max_participants', 50));
    }

    /**
     * Runs a service call of an action: refusals become a danger notification and halt the action.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    protected function call(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (MessagingException $exception) {
            $this->refuseAndHalt($exception->getMessage());
        } catch (AuthorizationException) {
            $this->refuseAndHalt(__('messaging.errors.not_allowed'));
        } finally {
            $this->conversationResolved = false;
        }
    }

    /**
     * Runs a service call outside an action; returns whether it succeeded.
     */
    protected function attempt(Closure $callback): bool
    {
        try {
            $callback();

            return true;
        } catch (MessagingException $exception) {
            $this->refuse($exception->getMessage());
        } catch (AuthorizationException) {
            $this->refuse(__('messaging.errors.not_allowed'));
        }

        return false;
    }

    protected function refuseAndHalt(string $message): never
    {
        $this->refuse($message);

        throw new Halt;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    protected function notifySuccess(string $key): void
    {
        $this->conversationResolved = false;

        Notification::make()->success()->title(__($key))->send();
    }
}
