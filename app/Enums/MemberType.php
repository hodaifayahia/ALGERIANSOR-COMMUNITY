<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * What a member is at the university (used for statistics). Staff members use the student panel.
 *
 * Alumni (ADR-045) are former students: they keep the student role and panel, and their academic details are
 * kept as history. Nobody registers as an alumnus: an administrator graduates a student.
 */
enum MemberType: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Student = 'student';
    case Teacher = 'teacher';
    case Staff = 'staff';
    case Alumni = 'alumni';

    /**
     * The member types offered at registration and in the administrators' user form.
     *
     * @return list<self>
     */
    public static function registrable(): array
    {
        return [self::Student, self::Teacher, self::Staff];
    }

    public function isRegistrable(): bool
    {
        return in_array($this, self::registrable(), true);
    }

    /**
     * The primary role a new member of this type receives.
     */
    public function defaultRole(): Role
    {
        return match ($this) {
            self::Student, self::Staff, self::Alumni => Role::Student,
            self::Teacher => Role::Teacher,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Student => 'info',
            self::Teacher => 'success',
            self::Staff => 'gray',
            self::Alumni => 'accent',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Student => Heroicon::OutlinedAcademicCap,
            self::Teacher => Heroicon::OutlinedPresentationChartBar,
            self::Staff => Heroicon::OutlinedBriefcase,
            self::Alumni => Heroicon::OutlinedCheckBadge,
        };
    }
}
