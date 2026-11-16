<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * What a member is at the university (used for statistics). Staff members use the student panel.
 */
enum MemberType: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Student = 'student';
    case Teacher = 'teacher';
    case Staff = 'staff';

    /**
     * The primary role a new member of this type receives.
     */
    public function defaultRole(): Role
    {
        return match ($this) {
            self::Student, self::Staff => Role::Student,
            self::Teacher => Role::Teacher,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Student => 'info',
            self::Teacher => 'success',
            self::Staff => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Student => Heroicon::OutlinedAcademicCap,
            self::Teacher => Heroicon::OutlinedPresentationChartBar,
            self::Staff => Heroicon::OutlinedBriefcase,
        };
    }
}
