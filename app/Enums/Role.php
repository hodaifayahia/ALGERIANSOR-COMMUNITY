<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Spatie roles. Admin, InstitutionAdmin, Teacher, Student and Partner are primary (exactly one per user);
 * MediaCell is an optional auxiliary role (held on top of a primary role).
 *
 * Only the Admin role is national (with `Access:AllInstitutions`, ADR-042); institution administrators are
 * restricted to their own institution.
 */
enum Role: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Admin = 'admin';
    case InstitutionAdmin = 'institution_admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Partner = 'partner';
    case MediaCell = 'media_cell';

    /**
     * The primary roles, in precedence order.
     *
     * @return list<self>
     */
    public static function primary(): array
    {
        return [self::Admin, self::InstitutionAdmin, self::Teacher, self::Student, self::Partner];
    }

    public function isPrimary(): bool
    {
        return in_array($this, self::primary(), true);
    }

    /**
     * Platform (admin) or institution administrator.
     */
    public function isAdministrator(): bool
    {
        return in_array($this, [self::Admin, self::InstitutionAdmin], true);
    }

    /**
     * The Filament panel id this role lands on (null for auxiliary roles).
     */
    public function panelId(): ?string
    {
        return match ($this) {
            self::Admin, self::InstitutionAdmin => 'admin',
            self::Teacher => 'teacher',
            self::Student => 'student',
            self::Partner => 'partner',
            self::MediaCell => null,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin, self::InstitutionAdmin => 'primary',
            self::Teacher => 'success',
            self::Student => 'info',
            self::Partner => 'accent',
            self::MediaCell => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Admin => Heroicon::OutlinedShieldCheck,
            self::InstitutionAdmin => Heroicon::OutlinedBuildingLibrary,
            self::Teacher => Heroicon::OutlinedPresentationChartBar,
            self::Student => Heroicon::OutlinedAcademicCap,
            self::Partner => Heroicon::OutlinedBuildingOffice2,
            self::MediaCell => Heroicon::OutlinedMegaphone,
        };
    }
}
