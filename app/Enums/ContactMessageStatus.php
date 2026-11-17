<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Handling state of a contact message in the admin inbox.
 */
enum ContactMessageStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case New = 'new';
    case InProgress = 'in_progress';
    case Answered = 'answered';
    case Closed = 'closed';
    case Spam = 'spam';

    /**
     * Messages that still need someone (new or in progress).
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::InProgress], true);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::InProgress => 'warning',
            self::Answered => 'success',
            self::Closed => 'gray',
            self::Spam => 'danger',
        };
    }
}
