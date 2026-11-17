<?php

namespace App\Models;

use App\Enums\ConversationType;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A conversation (Phases 5-6 contract §4): between two members (one row per pair, `direct_key`) or a group. Its
 * institution is the creator's (null for national administrators). Participants who left keep their row.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $institution_id
 * @property ConversationType $type
 * @property string|null $title
 * @property int|null $created_by
 * @property string|null $direct_key
 * @property Carbon|null $last_message_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ConversationParticipant> $participants
 * @property-read Collection<int, ConversationParticipant> $activeParticipants
 * @property-read Collection<int, User> $users
 * @property-read Collection<int, Message> $messages
 * @property-read Message|null $latestMessage
 * @property-read User|null $creator
 */
#[Fillable([
    'institution_id',
    'type',
    'title',
    'created_by',
    'direct_key',
    'last_message_at',
])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid;

    /**
     * Conversations of national administrators have no institution and must stay reachable from the other
     * participant's institution; access is always decided by participation (ConversationPolicy).
     */
    public static function institutionScopeIncludesShared(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'type' => ConversationType::class,
            'created_by' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * The key of the 1:1 conversation between two members ("min:max" user ids).
     */
    public static function directKey(User $first, User $second): string
    {
        $ids = [(int) $first->getKey(), (int) $second->getKey()];
        sort($ids);

        return $ids[0].':'.$ids[1];
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function activeParticipants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class)->whereNull('left_at');
    }

    /**
     * Every participant (including those who left), unscoped: national administrators have no institution.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withoutGlobalScope(InstitutionScope::class)
            ->withPivot(['is_admin', 'joined_at', 'left_at', 'last_read_message_id', 'cleared_before_id'])
            ->withTimestamps()
            ->withTrashed();
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')
            ->withoutGlobalScope(InstitutionScope::class)
            ->withTrashed();
    }

    public function isDirect(): bool
    {
        return $this->type === ConversationType::Direct;
    }

    public function isGroup(): bool
    {
        return $this->type === ConversationType::Group;
    }

    /**
     * The member's row (active or not), from the loaded participants when available.
     */
    public function participantFor(User $user): ?ConversationParticipant
    {
        if ($this->relationLoaded('participants')) {
            return $this->participants->firstWhere('user_id', (int) $user->getKey());
        }

        return $this->participants()->where('user_id', $user->getKey())->first();
    }

    /**
     * The group title, or the other member's name for a 1:1 conversation. Eager-load `users` when listing.
     */
    public function displayTitleFor(User $user): string
    {
        if ($this->isGroup()) {
            return (string) $this->title;
        }

        $other = $this->users->first(fn (User $member): bool => (int) $member->getKey() !== (int) $user->getKey());

        return $other->display_name ?? (string) __('messaging.unknown_member');
    }
}
