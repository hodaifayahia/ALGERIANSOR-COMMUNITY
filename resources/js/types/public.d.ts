/**
 * Public site types (Phase 3 contract §3.5, §4.4, §5.1, §6.3, §10.1). Shapes are produced by the PHP side:
 * App\Support\PublicSite\{ImageSource, PublicPageBuilder, SiteChrome, Seo\SeoData, Stats\StatsSnapshot}.
 */

import type { LocaleCode } from './index';

export type PublicPageKey =
    'home' | 'about' | 'app' | 'for_students' | 'for_teachers' | 'for_partners' | 'impact' | 'media_kit' | 'contact';

export type LegalPageKey = 'privacy' | 'terms' | 'cookies';

export type SectionTypeValue =
    | 'hero'
    | 'who_we_are'
    | 'partnership'
    | 'feature_tour'
    | 'audiences'
    | 'how_it_works'
    | 'live_impact'
    | 'featured_now'
    | 'app_showcase'
    | 'final_cta'
    | 'values_block'
    | 'pillars'
    | 'page_hero'
    | 'use_cases'
    | 'benefits'
    | 'rich_text'
    | 'testimonials'
    | 'partners'
    | 'team'
    | 'media_mentions'
    | 'faq'
    | 'story_timeline'
    | 'mission_vision_values'
    | 'asr_concept'
    | 'agreement'
    | 'app_download'
    | 'install_guide'
    | 'app_requirements'
    | 'app_permissions'
    | 'app_releases'
    | 'app_troubleshooting'
    | 'impact_reports'
    | 'brand_assets'
    | 'brand_colors'
    | 'official_descriptions'
    | 'press_photos'
    | 'fact_sheet'
    | 'contact_form'
    | 'contact_details'
    | 'news_social'
    | 'newsletter_signup'
    | 'partner_application_form';

export type SectionSourceValue = 'live' | 'showcase' | 'static' | 'empty';

/** An image as public pages render it (`<picture>` with AVIF then WebP sources). Never an original's URL. */
export interface ImageSource {
    src: string | null;
    webp_srcset: string | null;
    avif_srcset: string | null;
    width: number | null;
    height: number | null;
    alt: string;
}

/** One built section (PublicPageBuilder). `*_lang` is present only when the text fell back to another locale. */
export interface PublicSection<TData = Record<string, unknown>> {
    id: string;
    type: SectionTypeValue;
    anchor: string | null;
    eyebrow: string | null;
    heading: string | null;
    heading_lang?: LocaleCode;
    intro: string | null;
    intro_lang?: LocaleCode;
    source: SectionSourceValue;
    empty_behaviour: 'hide' | 'empty_state';
    data: TData;
    hidden?: boolean;
    admin_hint?: string;
    admin_url?: string | null;
}

export interface SeoAlternate {
    hreflang: LocaleCode | 'x-default';
    href: string;
}

export interface SeoData {
    title: string;
    description: string | null;
    canonical: string;
    robots: 'index,follow' | 'noindex,nofollow';
    alternates: SeoAlternate[];
    og: {
        type: 'website' | 'article';
        title: string;
        description: string | null;
        url: string;
        site_name: string;
        locale: 'ar_DZ' | 'fr_DZ' | 'en_US';
        locale_alternates: string[];
        image: { url: string; width: number; height: number; alt: string };
    };
    twitter: { card: 'summary_large_image' };
    /** JSON text of {"@context":"https://schema.org","@graph":[…]} (already escaped for a script tag). */
    json_ld: string | null;
}

export interface PublicPagePreview {
    variant: 'a' | 'b';
    locale: LocaleCode;
    hidden_count: number;
}

/** Props of pages/public/Page.vue. */
export interface PublicPageProps {
    pageKey: PublicPageKey;
    sections: PublicSection[];
    seo: SeoData;
    preview: PublicPagePreview | null;
}

/** Props every section component receives from pages/public/Page.vue. */
export interface SectionComponentProps<TData = Record<string, unknown>> {
    section: PublicSection<TData>;
    pageKey: PublicPageKey;
    preview: boolean;
}

export type SiteUrlKey =
    | 'home'
    | 'about'
    | 'app'
    | 'for_students'
    | 'for_teachers'
    | 'for_partners'
    | 'impact'
    | 'media_kit'
    | 'contact'
    | 'privacy'
    | 'terms'
    | 'cookies'
    | 'fact_sheet'
    | 'help'
    | 'register'
    | 'login';

export type SiteNavKey = 'about' | 'for_students' | 'for_teachers' | 'for_partners' | 'impact' | 'app' | 'contact';

export type SiteModuleKey =
    | 'community'
    | 'events'
    | 'initiatives'
    | 'projects'
    | 'incubator'
    | 'talents'
    | 'academy'
    | 'partners'
    | 'news'
    | 'agreements'
    | 'announcements';

export type SocialNetwork = 'email' | 'youtube' | 'facebook' | 'x' | 'instagram' | 'tiktok';

export type AnalyticsConsentValue = 'granted' | 'denied' | 'unset';

/** The shared `site` prop (App\Support\PublicSite\SiteChrome, contract §4.4). */
export interface SharedSite {
    demo: boolean;
    indexable: boolean;
    urls: Record<SiteUrlKey, string>;
    alternates: Partial<Record<LocaleCode, string>>;
    suggested_locale: LocaleCode | null;
    nav: { key: SiteNavKey; url: string }[];
    module_nav: { key: SiteModuleKey; url: string }[];
    contact: { email: string | null; phone: string | null; address: string | null; map_url: string | null };
    social: { network: SocialNetwork; url: string }[];
    company: {
        name: string;
        legal_form: string | null;
        registration_number: string | null;
        website: string | null;
        university: { name: string; short_name: string | null; url: string | null; logo: string | null };
    };
    footer: { about: string | null; partnership: string | null };
    app: {
        status: 'prerelease' | 'available';
        download_url: string | null;
        version: string | null;
        size_bytes: number | null;
        updated_at: string | null;
        play_store_url: string | null;
    };
    features: Record<string, boolean>;
    modules: Record<string, boolean>;
    analytics: {
        enabled: boolean;
        consent: AnalyticsConsentValue;
        consent_cookie: string;
        consent_version: string;
        consent_days: number;
    };
}

export type PublicMetricKey =
    | 'members'
    | 'students'
    | 'teachers'
    | 'staff'
    | 'verified_hours'
    | 'initiatives_completed'
    | 'beneficiaries'
    | 'partners'
    | 'projects_incubated'
    | 'app_downloads';

export type PublicChartKey = 'hours_per_month' | 'members_by_faculty' | 'initiatives_per_sdg';

export type StatsSourceValue = 'live' | 'showcase' | 'unavailable';

export interface ChartPoint {
    key: string;
    label: string;
    value: number;
}

/** StatsSnapshot::toArray() (contract §6.3). */
export interface StatsSnapshotArray {
    generated_at: string;
    metrics: Record<PublicMetricKey, { value: number | null; source: StatsSourceValue; label: string }>;
    charts: Record<PublicChartKey, { source: StatsSourceValue; label: string; series: ChartPoint[] }>;
}

/** The `privacy` prop of the legal pages (LegalPageController, contract §4.5). */
export interface LegalPrivacyProps {
    updated_at: string;
    retention: {
        contact_days: number;
        contact_trash_days: number;
        newsletter_pending_days: number;
        newsletter_confirmation_hours: number;
        conversion_days: number;
        visitor_cookie_days: number;
        variant_cookie_days: number;
        consent_cookie_days: number;
    };
    anpdp_reference: string | null;
    controller: { name: string; email: string | null; address: string | null };
}
