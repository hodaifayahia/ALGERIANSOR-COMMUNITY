<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A message of a conversation (Phases 5-6 contract §4): plain text (escaped on output, never auto-linked) and private
 * attachments. "Delete for everyone" soft-deletes it with a blank body (ADR P56-F); "delete for me" adds a
 * `message_deletions` row. Its institution is its conversation's.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $institution_id
 * @property int $conversation_id
 * @property int|null $user_id
 * @property string|null $body
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Conversation|null $conversation
 * @property-read User|null $sender
 * @property-read Collection<int, MessageDeletion> $deletions
 * @property-read Collection<int, ContentReport> $reports
 */
#[Fillable([
    'institution_id',
    'conversation_id',
    'user_id',
    'body',
    'edited_at',
])]
class Message extends Model implements HasMedia
{
    /** @use HasFactory<MessageFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, SoftDeletes;

    public const string ATTACHMENTS_COLLECTION = 'attachments';

    /**
     * MIME types of the extensions of `asr.messaging.attachment_mimes`.
     *
     * @var array<string, list<string>>
     */
    private const array MIME_TYPES_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'jpeg' => ['image/jpeg'],
        'jpg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * Conversations of national administrators have no institution and must stay reachable from the other
     * participant's institution; access is always decided by participation (ConversationPolicy).
     */
    public static function institutionScopeIncludesShared(): bool
    {
        return true;
    }

    protected static function booted(): void
    {
        static::creating(function (Message $message): void {
            if ($message->getAttribute('institution_id') === null && $message->conversation_id !== null) {
                $institutionId = Conversation::withoutInstitutionScope()->whereKey($message->conversation_id)->value('institution_id');

                if ($institutionId !== null) {
                    $message->setAttribute('institution_id', (int) $institutionId);
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'conversation_id' => 'integer',
            'user_id' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public static function attachmentMimeTypes(): array
    {
        $mimes = [];

        foreach ((array) config('asr.messaging.attachment_mimes', []) as $extension) {
            foreach (self::MIME_TYPES_BY_EXTENSION[strtolower((string) $extension)] ?? [] as $mime) {
                $mimes[] = $mime;
            }
        }

        return array_values(array_unique($mimes));
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Unscoped and with deleted accounts: national administrators have no institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * Members who deleted the message for themselves.
     *
     * @return HasMany<MessageDeletion, $this>
     */
    public function deletions(): HasMany
    {
        return $this->hasMany(MessageDeletion::class);
    }

    /**
     * @return MorphMany<ContentReport, $this>
     */
    public function reports(): MorphMany
    {
        return $this->morphMany(ContentReport::class, 'reportable');
    }

    /**
     * Messages the member has neither deleted for themselves nor cleared from their conversation view.
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $userId = (int) $user->getKey();
        $id = $query->qualifyColumn('id');
        $conversationId = $query->qualifyColumn('conversation_id');

        $query
            ->whereNotExists(function (QueryBuilder $deletions) use ($userId, $id): void {
                $deletions->selectRaw('1')
                    ->from('message_deletions')
                    ->whereColumn('message_deletions.message_id', $id)
                    ->where('message_deletions.user_id', $userId);
            })
            ->where($id, '>', function (QueryBuilder $cleared) use ($userId, $conversationId): void {
                $cleared->selectRaw('coalesce(max(conversation_participants.cleared_before_id), 0)')
                    ->from('conversation_participants')
                    ->whereColumn('conversation_participants.conversation_id', $conversationId)
                    ->where('conversation_participants.user_id', $userId);
            });
    }

    /**
     * The sender may edit a message that is not deleted within `asr.messaging.edit_window_minutes`.
     */
    public function isEditableBy(User $user): bool
    {
        return $this->user_id !== null
            && $this->user_id === (int) $user->getKey()
            && ! $this->trashed()
            && $this->created_at !== null
            && $this->created_at->gt(now()->subMinutes(max(0, (int) config('asr.messaging.edit_window_minutes', 15))));
    }

    /**
     * The body for output (escaped, line breaks kept), or the "deleted" notice. Render as `{!! $message->safeBody() !!}`.
     */
    public function safeBody(): string
    {
        if ($this->trashed()) {
            return e((string) __('messaging.deleted_message'));
        }

        return nl2br(e((string) $this->body), false);
    }

    public function excerpt(int $limit = 140): string
    {
        if ($this->trashed()) {
            return (string) __('messaging.deleted_message');
        }

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', (string) $this->body)), $limit);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(self::attachmentMimeTypes());
    }
}
