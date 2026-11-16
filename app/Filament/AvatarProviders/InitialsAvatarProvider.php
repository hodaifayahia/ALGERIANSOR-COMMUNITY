<?php

namespace App\Filament\AvatarProviders;

use App\Models\User;
use App\Support\Brand\BrandColors;
use App\Support\Brand\Contrast;
use App\Support\Brand\Palette;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Default avatar of members without a photo: their initials on a brand-coloured circle, as an inline
 * SVG data URI. Nothing is requested from a third party (Filament's default asks ui-avatars.com).
 *
 * Arabic display names give Arabic initials (User::$initials keeps them as separate letters).
 * The colour is derived from the record key, so a member keeps the same colour everywhere.
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    /**
     * Brand shades the circle is picked from: [scale, step].
     *
     * @var list<array{string, int}>
     */
    private const array BACKGROUNDS = [
        ['primary', 600],
        ['secondary', 700],
        ['accent', 700],
        ['ink', 700],
        ['primary', 800],
        ['accent', 800],
    ];

    /**
     * System fonts only: an SVG shown through an <img> element cannot use the page's web fonts.
     */
    private const string FONT_FAMILY = "'IBM Plex Sans Arabic', 'Inter Variable', system-ui, 'Segoe UI', Tahoma, 'Noto Sans Arabic', 'Noto Sans', sans-serif";

    public function get(Model|Authenticatable $record): string
    {
        $initials = $record instanceof User
            ? $record->initials
            : self::initialsOf(Filament::getNameForDefaultAvatar($record));

        $background = $this->backgroundFor($record);
        $foreground = Contrast::meetsAaText($background, '#FFFFFF') ? '#FFFFFF' : Palette::hex('ink', 950);

        $content = $initials === ''
            ? sprintf('<path fill="%s" d="M64 34a18 18 0 1 1 0 36 18 18 0 0 1 0-36Zm0 42c17 0 31 9 34 22a48 48 0 0 1-68 0c3-13 17-22 34-22Z"/>', $foreground)
            : sprintf(
                '<text x="64" y="64" fill="%s" font-family="%s" font-size="%d" font-weight="600" text-anchor="middle" dominant-baseline="central">%s</text>',
                $foreground,
                self::FONT_FAMILY,
                mb_strlen($initials) > 1 ? 48 : 56,
                htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            );

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            .sprintf('<circle cx="64" cy="64" r="64" fill="%s"/>', $background)
            .$content
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Up to two initials (first and last word), like User::$initials: Arabic letters are separated by a
     * zero-width non-joiner so they are not joined into a ligature, Latin ones are uppercased.
     */
    public static function initialsOf(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $letters = array_values(array_filter(array_map(
            static fn (string $word): string => mb_substr((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $word), 0, 1),
            $words,
        ), static fn (string $letter): bool => $letter !== ''));

        if ($letters === []) {
            return '';
        }

        $first = $letters[0];
        $last = count($letters) > 1 ? $letters[count($letters) - 1] : '';

        if ($last !== '' && preg_match('/\p{Arabic}/u', $first.$last) === 1) {
            return $first."\u{200C}".$last;
        }

        return mb_strtoupper($first.$last);
    }

    private function backgroundFor(Model|Authenticatable $record): string
    {
        $key = $record instanceof Model ? $record->getKey() : $record->getAuthIdentifier();
        $seed = is_scalar($key) ? (string) $key : Filament::getNameForDefaultAvatar($record);

        [$scale, $step] = self::BACKGROUNDS[crc32($seed) % count(self::BACKGROUNDS)];

        return BrandColors::palettes()[$scale][$step];
    }
}
