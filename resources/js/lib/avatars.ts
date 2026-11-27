/**
 * The nine illustrated avatars bundled in public/images/avatars (App\Support\Brand\IllustratedAvatars on the server):
 * the picture of people shown without a photo. Served by the site itself, never by a third party.
 */
export const ILLUSTRATED_AVATAR_COUNT = 9;

/** URL of one illustrated avatar (1 to 9; other numbers are clamped). */
export function illustratedAvatarUrl(preset: number): string {
    const safePreset = Math.min(Math.max(Math.trunc(preset) || 1, 1), ILLUSTRATED_AVATAR_COUNT);

    return `/images/avatars/avatar-${String(safePreset).padStart(2, '0')}.webp`;
}

/** A stable illustrated avatar for a name or any other seed: the same seed always gives the same picture. */
export function illustratedAvatarFor(seed: string): string {
    let hash = 7;

    for (const character of seed) {
        hash = (hash * 31 + (character.codePointAt(0) ?? 0)) % 2147483647;
    }

    return illustratedAvatarUrl((hash % ILLUSTRATED_AVATAR_COUNT) + 1);
}
