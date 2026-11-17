<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Why a member reports a post or a comment.
 */
enum ReportReason: string implements HasLabel
{
    use HasTranslatedLabel;

    case Spam = 'spam';
    case Harassment = 'harassment';
    case Hate = 'hate';
    case Misinformation = 'misinformation';
    case Inappropriate = 'inappropriate';
    case Other = 'other';
}
