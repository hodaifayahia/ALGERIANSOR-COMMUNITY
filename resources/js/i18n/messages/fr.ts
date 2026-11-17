import { mergeNamespaces, type MessageSchema } from './merge';

/**
 * French interface strings: every namespace file of ../locales/fr, eagerly bundled into this locale's own chunk
 * (loaded by loadLocaleMessages() in ../index.ts; P3-K).
 */
const messages: MessageSchema = mergeNamespaces(
    import.meta.glob<MessageSchema>('../locales/fr/*.json', { eager: true, import: 'default' }),
);

export default messages;
