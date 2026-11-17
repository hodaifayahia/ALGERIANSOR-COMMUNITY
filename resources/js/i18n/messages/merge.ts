import type { LocaleMessageValue, VueMessageType } from 'vue-i18n';

/** One locale's message tree: namespace (file name) => messages. */
export type MessageSchema = Record<string, LocaleMessageValue<VueMessageType>>;

/**
 * Merges the namespace files of one locale (`../locales/<locale>/<namespace>.json`, ADR-046) into one message tree.
 */
export function mergeNamespaces(files: Record<string, MessageSchema>): MessageSchema {
    const messages: MessageSchema = {};

    for (const [path, catalogue] of Object.entries(files)) {
        const match = /\/([^/]+)\.json$/.exec(path);

        if (match !== null) {
            messages[match[1]] = catalogue;
        }
    }

    return messages;
}
