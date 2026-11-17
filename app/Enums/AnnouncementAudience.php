<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Who an announcement targets (AnnouncementTargeting): everyone, roles, a faculty, a department, academic levels or
 * the active members of one space.
 */
enum AnnouncementAudience: string implements HasLabel
{
    use HasTranslatedLabel;

    case All = 'all';
    case Role = 'role';
    case Faculty = 'faculty';
    case Department = 'department';
    case Level = 'level';
    case Space = 'space';
}
