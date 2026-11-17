<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's participation in a conversation: group admin flag, read position (`last_read_message_id`), "clear for me"
 * position (`cleared_before_id`) and departure (`left_at`).
 *
 * @property int $id
 * @property int $conversation_id
 * @property int $user_id
 * @property bool $is_admin
 * @property Carbon $joined_at
 * @property Carbon|null $left_at
 * @property int|null $last_read_message_id
 * @property int|null $cleared_before_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Conversation|null $conversation
 * @property-read User|null $user
 */
#[Fillable([
    'conversation_id',
    'user_id',
    'is_admin',
    'joined_at',
    'left_at',
    'last_read_message_id',
    'cleared_before_id',
])]
class ConversationParticipant extends Model
{
    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conversation_id' => 'integer',
            'user_id' => 'integer',
            'is_admin' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'last_read_message_id' => 'integer',
            'cleared_before_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Unscoped: national administrators have no institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    public function isActive(): bool
    {
        return $this->left_at === null;
    }

    /**
     * @param  Builder<ConversationParticipant>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('left_at'));
    }
}
