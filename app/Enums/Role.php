<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Spatie roles. Admin, Teacher and Student are primary (exactly one per user);
 * MediaCell is an optional auxiliary role (held on top of a primary role).
 */
enum Role: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case MediaCell = 'media_cell';

    /**
     * The primary roles, in precedence order.
     *
     * @return list<self>
     */
    public static function primary(): array
    {
        return [self::Admin, self::Teacher, self::Student];
    }

    public function isPrimary(): bool
    {
        return in_array($this, self::primary(), true);
    }

    /**
     * The Filament panel id this role lands on (null for auxiliary roles).
     */
    public function panelId(): ?string
    {
        return match ($this) {
            self::Admin => 'admin',
            self::Teacher => 'teacher',
            self::Student => 'student',
            self::MediaCell => null,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Teacher => 'success',
            self::Student => 'info',
            self::MediaCell => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Admin => Heroicon::OutlinedShieldCheck,
            self::Teacher => Heroicon::OutlinedPresentationChartBar,
            self::Student => Heroicon::OutlinedAcademicCap,
            self::MediaCell => Heroicon::OutlinedMegaphone,
        };
    }
}
