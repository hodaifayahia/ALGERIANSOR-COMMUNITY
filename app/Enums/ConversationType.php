<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of a conversation (`conversations.type`): between two members, or a group of up to
 * `asr.messaging.group_max_participants` members.
 */
enum ConversationType: string implements HasLabel
{
    use HasTranslatedLabel;

    case Direct = 'direct';
    case Group = 'group';
}
