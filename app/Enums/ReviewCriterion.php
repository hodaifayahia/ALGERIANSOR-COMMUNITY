<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Fixed SRFP rubric criteria (Phase 7 contract §2, ADR P7-E), weighted by ProjectSettings::rubric_weights.
 */
enum ReviewCriterion: string implements HasLabel
{
    use HasTranslatedLabel;

    case Relevance = 'relevance';
    case Feasibility = 'feasibility';
    case Impact = 'impact';
    case Innovation = 'innovation';
    case Sustainability = 'sustainability';

    /**
     * The help text shown to reviewers (`projects.criteria_help.<value>`).
     */
    public function description(): string
    {
        $key = 'projects.criteria_help.'.$this->value;
        $description = __($key);

        return is_string($description) ? $description : $key;
    }
}
