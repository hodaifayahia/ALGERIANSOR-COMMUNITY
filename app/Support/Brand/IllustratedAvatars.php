<?php

namespace App\Support\Brand;

use App\Models\User;

/**
 * The nine illustrated avatars bundled with the platform (public/images/avatars/avatar-01.webp … avatar-09.webp).
 *
 * They are the picture of members without a photo, in the panels and on the account pages: a member may pick the one
 * that represents them on the profile page (users.avatar_preset); otherwise one is derived from their public uuid, so a
 * member keeps the same picture everywhere. An uploaded photo always takes precedence (User::getFilamentAvatarUrl()).
 * The files are served by the application itself: nothing is requested from a third party (privacy rule 10).
 */
final class IllustratedAvatars
{
    public const int COUNT = 9;

    /**
     * Every preset number, in display order.
     *
     * @return list<int>
     */
    public static function presets(): array
    {
        return range(1, self::COUNT);
    }

    public static function isValid(mixed $preset): bool
    {
        return is_int($preset) && $preset >= 1 && $preset <= self::COUNT;
    }

    /**
     * Path of a preset's image, relative to public/.
     */
    public static function path(int $preset): string
    {
        return sprintf('images/avatars/avatar-%02d.webp', $preset);
    }

    public static function url(int $preset): string
    {
        return asset(self::path($preset));
    }

    /**
     * A preset derived from any stable string (a uuid, a name): the same seed always gives the same picture.
     */
    public static function presetForSeed(string $seed): int
    {
        return (crc32($seed) % self::COUNT) + 1;
    }

    /**
     * The preset the member picked, or the one derived from their public uuid.
     */
    public static function presetFor(User $user): int
    {
        $chosen = $user->avatar_preset;

        if (self::isValid($chosen)) {
            return $chosen;
        }

        return self::presetForSeed((string) ($user->uuid ?? $user->getKey()));
    }

    public static function urlFor(User $user): string
    {
        return self::url(self::presetFor($user));
    }
}
