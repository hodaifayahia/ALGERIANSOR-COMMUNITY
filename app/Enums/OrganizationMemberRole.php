<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Role of a user inside a partner organisation (`organization_user.role`). Phase 2 only creates owners
 * (the approved applicant); inviting extra members arrives in Phase 9.
 */
enum OrganizationMemberRole: string implements HasLabel
{
    use HasTranslatedLabel;

    case Owner = 'owner';
    case Member = 'member';
}
