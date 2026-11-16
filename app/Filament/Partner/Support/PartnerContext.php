<?php

namespace App\Filament\Partner\Support;

use App\Models\Organization;
use App\Models\User;
use Filament\Facades\Filament;

/**
 * The signed-in partner and its organisation, always derived from the authenticated account (never from page
 * state), so a partner can only ever see and edit its own organisation.
 */
final class PartnerContext
{
    public static function partner(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isPartner() ? $user : null;
    }

    /**
     * The partner's first active, non-deleted organisation (User::primaryOrganization()), loaded with its media.
     */
    public static function organization(): ?Organization
    {
        $organization = self::partner()?->primaryOrganization();

        $organization?->loadMissing('media');

        return $organization;
    }
}
