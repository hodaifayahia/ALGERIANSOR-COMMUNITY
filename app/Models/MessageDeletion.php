<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * "Deleted for me": the member no longer sees the message (ADR P56-F). Created_at only.
 *
 * @property int $id
 * @property int $message_id
 * @property int $user_id
 * @property Carbon|null $created_at
 * @property-read Message|null $message
 */
#[Fillable(['message_id', 'user_id'])]
class MessageDeletion extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'message_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class)->withTrashed();
    }
}
