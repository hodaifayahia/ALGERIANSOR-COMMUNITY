import { createI18n } from 'vue-i18n';
import type { MessageSchema } from './messages/merge';
import type { LocaleCode } from '@/types';

/**
 * Interface strings of the Inertia pages, one JSON file per top-level namespace and locale
 * (`./locales/<locale>/<namespace>.json`, ADR-046): parallel work adds or owns whole files instead of editing one shared
 * catalogue. Every locale must provide the same namespaces and keys (checked by tests/Feature/I18n and
 * tests/Feature/Auth/TranslationFilesTest.php).
 *
 * Loading (P3-K, amendment of ADR-046): each locale is its own chunk (`./messages/<locale>.ts`, an eager glob of that
 * locale's namespace files), imported dynamically, so a page downloads only the strings of its own language.
 */
export type { MessageSchema };

export const supportedLocales: readonly LocaleCode[] = ['ar', 'fr', 'en'];

const loaders: Record<LocaleCode, () => Promise<{ default: MessageSchema }>> = {
    ar: () => import('./messages/ar'),
    fr: () => import('./messages/fr'),
    en: () => import('./messages/en'),
};

export function isLocaleCode(value: unknown): value is LocaleCode {
    return typeof value === 'string' && (supportedLocales as readonly string[]).includes(value);
}

/**
 * The messages of one locale (its own chunk); unknown codes load Arabic.
 */
export async function loadLocaleMessages(locale: unknown): Promise<MessageSchema> {
    const code: LocaleCode = isLocaleCode(locale) ? locale : 'ar';

    return (await loaders[code]()).default;
}

/**
 * A new instance per Vue app (one per SSR request), so no translation state is shared between visitors.
 * The locale comes from the shared `app.locale` prop; pass its messages (loadLocaleMessages()) so the first render
 * already has them. Other locales are added with `i18n.global.setLocaleMessage()` when the visitor switches.
 */
export function createAppI18n(locale: unknown, messages: Partial<Record<LocaleCode, MessageSchema>> = {}) {
    const code: LocaleCode = isLocaleCode(locale) ? locale : 'ar';

    return createI18n({
        legacy: false,
        locale: code,
        fallbackLocale: false,
        messages: messages as Record<string, MessageSchema>,
        globalInjection: true,
        missingWarn: import.meta.env.DEV,
        fallbackWarn: import.meta.env.DEV,
    });
}

export type AppI18n = ReturnType<typeof createAppI18n>;
