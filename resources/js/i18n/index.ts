import { createI18n } from 'vue-i18n';
import type { LocaleMessageValue, VueMessageType } from 'vue-i18n';
import type { LocaleCode } from '@/types';

/**
 * Interface strings of the Inertia pages, one JSON file per top-level namespace and locale
 * (`./locales/<locale>/<namespace>.json`, ADR-046): parallel work adds or owns whole files instead of editing one shared
 * catalogue. Every locale must provide the same namespaces and keys (checked by tests/Feature/I18n and
 * tests/Feature/Auth/TranslationFilesTest.php).
 */
export type MessageSchema = Record<string, LocaleMessageValue<VueMessageType>>;

export const supportedLocales: readonly LocaleCode[] = ['ar', 'fr', 'en'];

const catalogueFiles = import.meta.glob<MessageSchema>('./locales/*/*.json', {
    eager: true,
    import: 'default',
});

export function isLocaleCode(value: unknown): value is LocaleCode {
    return typeof value === 'string' && (supportedLocales as readonly string[]).includes(value);
}

/**
 * Merges the namespace files into one message tree per locale (namespace = file name).
 */
function buildMessages(): Record<LocaleCode, MessageSchema> {
    const messages: Record<LocaleCode, MessageSchema> = { ar: {}, fr: {}, en: {} };

    for (const [path, catalogue] of Object.entries(catalogueFiles)) {
        const match = /\/locales\/([^/]+)\/([^/]+)\.json$/.exec(path);

        if (match === null || !isLocaleCode(match[1])) {
            continue;
        }

        messages[match[1]][match[2]] = catalogue;
    }

    return messages;
}

const messages = buildMessages();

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
