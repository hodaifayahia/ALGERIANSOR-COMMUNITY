<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Tabs of the community feed: latest, popular this week, the member's spaces, saved posts.
 */
enum FeedTab: string implements HasLabel
{
    use HasTranslatedLabel;

    case Latest = 'latest';
    case Popular = 'popular';
    case MySpaces = 'spaces';
    case Saved = 'saved';
}
