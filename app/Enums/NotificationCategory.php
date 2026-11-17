<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Category of a notification sent to a member (ADR P56-G): in-app delivery is always on, e-mail follows the member's
 * preference (NotificationPreferences), community e-mails are off by default and account e-mails cannot be turned off.
 */
enum NotificationCategory: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Announcements = 'announcements';
    case Community = 'community';
    case Events = 'events';
    case Volunteering = 'volunteering';
    case Projects = 'projects';
    case Recognition = 'recognition';
    case Administration = 'administration';
    case Account = 'account';

    /**
     * Whether e-mail is on when the member has not chosen.
     */
    public function mailDefault(): bool
    {
        return $this !== self::Community;
    }

    /**
     * Whether the e-mail preference is locked on.
     */
    public function mailLocked(): bool
    {
        return $this === self::Account;
    }

    public function description(): string
    {
        $key = 'notifications.categories_help.'.$this->value;
        $description = __($key);

        return is_string($description) ? $description : $key;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Announcements => Heroicon::OutlinedMegaphone,
            self::Community => Heroicon::OutlinedUserGroup,
            self::Events => Heroicon::OutlinedCalendarDays,
            self::Volunteering => Heroicon::OutlinedHandRaised,
            self::Projects => Heroicon::OutlinedLightBulb,
            self::Recognition => Heroicon::OutlinedTrophy,
            self::Administration => Heroicon::OutlinedClipboardDocumentCheck,
            self::Account => Heroicon::OutlinedShieldCheck,
        };
    }
}
