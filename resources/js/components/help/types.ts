/**
 * Help centre payloads (Phase 11 contract §6.5, §8.2), shared by the help pages and components.
 */
export interface HelpGuideCard {
    key: string;
    slug: string;
    kind: 'role' | 'topic';
    title: string;
    summary: string;
    roles: string[];
    url: string;
    print_url: string | null;
}

export interface HelpGuideDocument extends HelpGuideCard {
    html: string;
    updated_at: string;
}

export interface HelpTocEntry {
    id: string;
    text: string;
    level: number;
}
