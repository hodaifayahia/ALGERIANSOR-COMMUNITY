<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Role of a student in an SRFP project team (Phase 7 contract §2): one lead, members added by the lead.
 */
enum ProjectMemberRole: string implements HasLabel
{
    use HasTranslatedLabel;

    case Lead = 'lead';
    case Member = 'member';
}
