import { onMounted, readonly, ref } from 'vue';

export type ThemePreference = 'light' | 'dark' | 'system';

/**
 * Storage key and values shared with the Filament panels (Filament 5 stores `filament:theme:mode`), so the public
 * site and the panels follow the same choice. The legacy `theme` key is read as a fallback and kept in sync.
 */
export const THEME_STORAGE_KEY = 'filament:theme:mode';

const LEGACY_THEME_STORAGE_KEY = 'theme';

export const themePreferences: readonly ThemePreference[] = ['light', 'dark', 'system'];

// Module state, only changed in the browser (onMounted / user actions): server renders always see 'system'.
const preference = ref<ThemePreference>('system');
const resolved = ref<'light' | 'dark'>('light');
let listening = false;

function isThemePreference(value: unknown): value is ThemePreference {
    return typeof value === 'string' && (themePreferences as readonly string[]).includes(value);
}

function readStoredPreference(): ThemePreference {
    try {
        const stored =
            window.localStorage.getItem(THEME_STORAGE_KEY) ?? window.localStorage.getItem(LEGACY_THEME_STORAGE_KEY);

        return isThemePreference(stored) ? stored : 'system';
    } catch {
        return 'system';
    }
}

function systemPrefersDark(): boolean {
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function applyPreference(): void {
    resolved.value =
        preference.value === 'dark' || (preference.value === 'system' && systemPrefersDark()) ? 'dark' : 'light';

    document.documentElement.classList.toggle('dark', resolved.value === 'dark');
    document.documentElement.style.colorScheme = resolved.value;
}

function startListening(): void {
    preference.value = readStoredPreference();
    applyPreference();

    if (listening) {
        return;
    }

    listening = true;

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (preference.value === 'system') {
            applyPreference();
        }
    });

    // Another tab (or a Filament panel) changed the preference.
    window.addEventListener('storage', (event) => {
        if (event.key === THEME_STORAGE_KEY || event.key === LEGACY_THEME_STORAGE_KEY) {
            preference.value = readStoredPreference();
            applyPreference();
        }
    });
}

/**
 * Light / dark / system colour scheme, applied as the `.dark` class on <html>.
 */
export function useTheme() {
    onMounted(startListening);

    function setTheme(value: ThemePreference): void {
        preference.value = value;

        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, value);
            window.localStorage.setItem(LEGACY_THEME_STORAGE_KEY, value);
        } catch {
            // Storage can be unavailable (private mode): the choice then lasts for this page only.
        }

        applyPreference();
    }

    function nextTheme(): ThemePreference {
        const index = themePreferences.indexOf(preference.value);

        return themePreferences[(index + 1) % themePreferences.length];
    }

    function cycleTheme(): void {
        setTheme(nextTheme());
    }

    return {
        preference: readonly(preference),
        resolved: readonly(resolved),
        setTheme,
        nextTheme,
        cycleTheme,
    };
}
