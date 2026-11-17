<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Type of a community post. Reflections are written by teachers; polls by teachers or the space's owner and
 * moderators (ADR P4-M); questions can have one best answer (ADR P4-J).
 */
enum PostType: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Discussion = 'discussion';
    case Question = 'question';
    case Reflection = 'reflection';
    case Resource = 'resource';
    case Poll = 'poll';

    public function requiresTitle(): bool
    {
        return $this !== self::Discussion;
    }

    public function requiresBody(): bool
    {
        return in_array($this, [self::Discussion, self::Question, self::Reflection], true);
    }

    public function allowsAttachments(): bool
    {
        return $this !== self::Poll;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Discussion => Heroicon::OutlinedChatBubbleLeftRight,
            self::Question => Heroicon::OutlinedQuestionMarkCircle,
            self::Reflection => Heroicon::OutlinedLightBulb,
            self::Resource => Heroicon::OutlinedPaperClip,
            self::Poll => Heroicon::OutlinedChartBar,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Discussion => 'primary',
            self::Question => 'info',
            self::Reflection => 'accent',
            self::Resource => 'secondary',
            self::Poll => 'warning',
        };
    }
}
