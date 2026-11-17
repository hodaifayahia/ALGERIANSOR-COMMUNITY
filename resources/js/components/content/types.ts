import type { ImageSource, LocaleCode } from '@/types';

/**
 * `data` shapes of the content library sections (contract §3.5), produced by the presenters of
 * App\Support\PublicSite\Sections\Presenters\{Testimonials,Partners,Team,MediaMentions,Faq}Presenter.
 * `*_lang` is set only when the text is in another language than the page's (WCAG 3.1.2).
 */

export interface TestimonialItem {
    id: string;
    audience: 'student' | 'teacher' | 'partner' | 'alumni';
    quote: string;
    quote_lang: LocaleCode | null;
    name: string;
    name_lang: LocaleCode | null;
    role: string | null;
    role_lang: LocaleCode | null;
    context: string | null;
    context_lang: LocaleCode | null;
    organization: string | null;
    organization_lang: LocaleCode | null;
    initials: string;
    video_url: string | null;
    photo: ImageSource | null;
}

export interface TestimonialsData {
    items: TestimonialItem[];
    show_consent_note: boolean;
}

export type PartnerTierValue = 'strategic' | 'supporting' | 'media';

export interface PartnerItem {
    id: string;
    name: string;
    name_lang: LocaleCode | null;
    logo: ImageSource | null;
    monogram: string;
    color: string;
    url: string | null;
}

export interface PartnerGroup {
    tier: PartnerTierValue | null;
    items: PartnerItem[];
}

export interface AgreementItem {
    id: string;
    title: string;
    title_lang: LocaleCode | null;
    partner: string | null;
    partner_lang: LocaleCode | null;
    signed_on: string | null;
    expires_on: string | null;
}

export interface PartnersData {
    groups: PartnerGroup[];
    agreements: AgreementItem[];
    become_partner_href: string | null;
}

export interface TeamMemberItem {
    id: string;
    name: string;
    name_lang: LocaleCode | null;
    other_name: string | null;
    other_name_lang: LocaleCode | null;
    role: string | null;
    role_lang: LocaleCode | null;
    bio: string | null;
    bio_lang: LocaleCode | null;
    photo: ImageSource | null;
    initials: string;
    linkedin_url: string | null;
}

export interface TeamData {
    groups: { group: 'community' | 'university'; items: TeamMemberItem[] }[];
}

export type MediaMentionKindValue = 'press' | 'online' | 'tv' | 'radio' | 'podcast';

export interface MediaMentionItem {
    id: string;
    kind: MediaMentionKindValue;
    icon: string;
    outlet: string;
    outlet_lang: LocaleCode | null;
    title: string;
    title_lang: LocaleCode | null;
    piece_lang: LocaleCode | null;
    url: string | null;
    published_on: string | null;
    logo: ImageSource | null;
}

export interface MediaMentionsData {
    items: MediaMentionItem[];
}

export type FaqCategoryValue = 'general' | 'students' | 'teachers' | 'partners' | 'app' | 'privacy';

export interface FaqItemData {
    id: string;
    question: string;
    question_lang: LocaleCode | null;
    /** Rendered by App\Support\PublicSite\SafeMarkdown (raw HTML stripped, unsafe links removed). */
    answer_html: string;
    answer_lang: LocaleCode | null;
}

export interface FaqGroup {
    category: FaqCategoryValue;
    anchor: string;
    items: FaqItemData[];
}

export interface FaqData {
    groups: FaqGroup[];
    more_href: string | null;
}

/**
 * `lang` and `dir` attributes for a text in another language than the page's; nothing when it is the page's.
 */
export function langAttrs(lang: LocaleCode | null | undefined): { lang?: LocaleCode; dir?: 'rtl' | 'ltr' } {
    if (!lang) {
        return {};
    }

    return { lang, dir: lang === 'ar' ? 'rtl' : 'ltr' };
}
