<?php

namespace App\Settings;

/**
 * Brand colours (group `branding`). Hex values; the palette generator derives the 50–950 scales.
 */
class BrandingSettings extends AsrSettings
{
    public string $primary_color;

    public string $secondary_color;

    public string $accent_color;

    public static function group(): string
    {
        return 'branding';
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'primary_color' => '#0E7C86',
            'secondary_color' => '#1F6F4A',
            'accent_color' => '#C8892B',
        ];
    }
}
