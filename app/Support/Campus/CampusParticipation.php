<?php

namespace App\Support\Campus;

use App\Enums\Role;
use App\Models\User;
use App\Settings\FeatureSettings;

/**
 * Who takes part in the campus modules (Phases 5-6 contract §5.1): active members with an institution whose primary
 * role is teacher or student (staff and alumni included), while the module's feature flag is on. Administrators act
 * through permissions, partners never take part.
 */
final class CampusParticipation
{
    /**
     * @param  string  $feature  FeatureSettings flag: announcements, events, initiatives, projects or incubator
     */
    public static function isParticipant(User $user, string $feature): bool
    {
        return $user->isActive()
            && $user->institution_id !== null
            && in_array($user->primaryRole(), [Role::Teacher, Role::Student], true)
            && self::featureOn($feature);
    }

    public static function isTeacherParticipant(User $user, string $feature): bool
    {
        return self::isParticipant($user, $feature) && $user->primaryRole() === Role::Teacher;
    }

    public static function featureOn(string $feature): bool
    {
        return (bool) FeatureSettings::valueOrDefault($feature);
    }
}
