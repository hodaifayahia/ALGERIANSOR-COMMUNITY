<?php

namespace App\Support\Help;

use App\Enums\HelpGuide;
use App\Models\User;
use App\Support\PublicSite\LocalizedUrl;

/**
 * Links into the help centre from the authenticated surfaces (Phase 11 contract §8.3): the panel user menu points to
 * the member's role guide, or to the help index when his role has none (media cell, no role).
 */
final class HelpLinks
{
    public static function forUser(mixed $user): string
    {
        $guide = HelpGuide::forUser($user instanceof User ? $user : null);

        return $guide === null
            ? LocalizedUrl::route('help.index')
            : LocalizedUrl::route('help.show', ['guide' => $guide->slug()]);
    }
}
