import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

/**
 * Merge class names: conditional classes (clsx) with Tailwind conflicts resolved (tailwind-merge).
 */
export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}

/**
 * Black or white text, whichever contrasts more with a #RRGGBB background (WCAG relative luminance).
 * Used for the official SDG colours, several of which are too light for white text.
 */
export function readableTextColor(hex: string): '#FFFFFF' | '#111827' {
    const match = /^#?([0-9a-f]{6})$/i.exec(hex.trim());

    if (!match) {
        return '#111827';
    }

    const value = parseInt(match[1], 16);
    const channels = [(value >> 16) & 0xff, (value >> 8) & 0xff, value & 0xff].map((channel) => {
        const srgb = channel / 255;

        return srgb <= 0.03928 ? srgb / 12.92 : ((srgb + 0.055) / 1.055) ** 2.4;
    });

    const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
    const contrastWithWhite = 1.05 / (luminance + 0.05);
    const contrastWithDark = (luminance + 0.05) / 0.0601;

    return contrastWithWhite >= contrastWithDark ? '#FFFFFF' : '#111827';
}
