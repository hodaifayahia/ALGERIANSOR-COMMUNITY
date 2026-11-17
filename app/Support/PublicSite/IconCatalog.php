<?php

namespace App\Support\PublicSite;

use Illuminate\Support\Str;

/**
 * Lucide icon names admins may store in section content and company values (contract §10.5).
 *
 * resources/js/lib/icons.ts imports exactly these icons (a test keeps both lists identical); `circle-help` is the
 * fallback for unknown names.
 */
final class IconCatalog
{
    public const string FALLBACK = 'circle-help';

    /**
     * @var list<string>
     */
    public const array NAMES = [
        'award', 'badge-check', 'bell-ring', 'book-open-check', 'briefcase-business', 'building', 'calendar-check',
        'calendar-days', 'camera', 'chart-bar', 'chart-column', 'chart-column-increasing', 'clock', 'compass', 'droplets',
        'eye', 'file-text', 'fingerprint-pattern', 'globe', 'graduation-cap', 'hand-heart', 'handshake', 'heart-handshake',
        'landmark', 'laptop', 'lightbulb', 'list-checks', 'mail-check', 'map-pin', 'megaphone', 'message-circle',
        'messages-square', 'newspaper', 'presentation', 'qr-code', 'radio-tower', 'scroll-text', 'send', 'shield-check',
        'sparkles', 'sprout', 'target', 'tree-palm', 'trophy', 'user-check', 'user-plus', 'users', 'users-round',
        'wifi-off', 'circle-help',
    ];

    /**
     * Options for admin selects: name => readable label (the names are technical identifiers, not UI copy).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::NAMES as $name) {
            $options[$name] = Str::headline($name);
        }

        return $options;
    }

    public static function has(?string $name): bool
    {
        return is_string($name) && in_array($name, self::NAMES, true);
    }

    /**
     * The name when it is in the catalogue, else the fallback.
     */
    public static function normalize(?string $name): string
    {
        return self::has($name) ? (string) $name : self::FALLBACK;
    }
}
