import { createI18n } from 'vue-i18n';
import type { LocaleCode } from '@/types';
import ar from './locales/ar.json';
import en from './locales/en.json';
import fr from './locales/fr.json';

/**
 * Interface strings of the Inertia pages. Arabic is the reference schema: French and English must provide the
 * same keys (checked here by the type of `messages` and by tests/Feature/Auth/TranslationFilesTest.php).
 */
export type MessageSchema = typeof ar;

export const supportedLocales: readonly LocaleCode[] = ['ar', 'fr', 'en'];

const messages: Record<LocaleCode, MessageSchema> = { ar, fr, en };

export function isLocaleCode(value: unknown): value is LocaleCode {
    return typeof value === 'string' && (supportedLocales as readonly string[]).includes(value);
}

/**
 * A new instance per Vue app (one per SSR request), so no translation state is shared between visitors.
 * The locale comes from the shared `app.locale` prop (chosen by the SetLocale middleware).
 */
export function createAppI18n(locale: unknown) {
    return createI18n({
        legacy: false,
        locale: isLocaleCode(locale) ? locale : 'ar',
        fallbackLocale: 'en',
        messages,
        globalInjection: true,
        missingWarn: import.meta.env.DEV,
        fallbackWarn: import.meta.env.DEV,
    });
}

export type AppI18n = ReturnType<typeof createAppI18n>;
