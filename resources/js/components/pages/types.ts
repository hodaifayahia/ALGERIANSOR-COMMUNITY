/**
 * Payload types of the T4 sections (about, app, impact and media kit pages). Shapes are produced by the presenters in
 * app/Support/PublicSite/Sections/Presenters (their PHPDoc documents the same `data`).
 */

import type { ImageSource, LocaleCode } from '@/types';

/** `lang` and `dir` attributes for a text that fell back to another locale (WCAG 3.1.2); nothing otherwise. */
export function langAttrs(lang: LocaleCode | string | null | undefined): { lang?: string; dir?: 'rtl' | 'ltr' } {
    if (!lang) {
        return {};
    }

    return { lang, dir: lang === 'ar' ? 'rtl' : 'ltr' };
}

export interface UniversityData {
    name: string;
    short_name: string | null;
    url: string | null;
    logo: string | null;
}

export interface StoryTimelineData {
    story_heading: string | null;
    timeline_heading: string | null;
    company: {
        name: string | null;
        name_ar: string | null;
        legal_form: string | null;
        registration_number: string | null;
        founding_year: number | null;
        headquarters: string | null;
        tagline: string | null;
        website: string | null;
    };
    summary: string | null;
    summary_lang?: LocaleCode;
    founding_story: string | null;
    founding_story_lang?: LocaleCode;
    full_story_html: string | null;
    timeline: {
        date: string | null;
        title: string;
        title_lang?: LocaleCode;
        description: string | null;
        description_lang?: LocaleCode;
    }[];
    awards: { year: number | null; title: string; issuer: string | null; url: string | null }[];
    university: UniversityData;
    image: ImageSource;
}

export interface MissionVisionValuesData {
    mission_label: string | null;
    vision_label: string | null;
    values_heading: string | null;
    mission: string | null;
    mission_lang?: LocaleCode;
    vision: string | null;
    vision_lang?: LocaleCode;
    values: {
        icon: string;
        title: string;
        title_lang?: LocaleCode;
        description: string | null;
        description_lang?: LocaleCode;
    }[];
}

export interface AsrConceptData {
    items: { key: string; title: string; title_lang?: LocaleCode; text: string | null; text_lang?: LocaleCode }[];
}

export type AgreementParty = 'university' | 'algeriansor';

export interface AgreementData {
    link_label: string | null;
    link_href: string | null;
    agreement: {
        title: string;
        status: string;
        status_label: string;
        type: string | null;
        type_label: string | null;
        parties: { name: string; represented_by: string | null }[];
        commitments: { party: AgreementParty | string | null; text: string; progress: number }[];
        objectives: string | null;
        reference: string | null;
        signed_at: string | null;
        start_date: string | null;
        end_date: string | null;
        signatories: { party: AgreementParty | string | null; name: string; title: string | null }[];
        shows_signing: boolean;
        is_proposed: boolean;
    };
    university: UniversityData;
    lead_faculty: { name: string; short_name: string | null } | null;
}

export interface PublicRelease {
    version: string;
    version_code: number;
    size_bytes: number | null;
    sha256: string | null;
    released_at: string | null;
    min_android: string;
    download_url: string;
}

export interface AppDownloadData {
    status: 'available' | 'prerelease';
    release: PublicRelease | null;
    qr_code: string | null;
    play_store_url: string | null;
    install_guide_anchor: string | null;
}

export interface InstallGuideData {
    steps: {
        key: string;
        title: string;
        title_lang?: LocaleCode;
        text: string | null;
        text_lang?: LocaleCode;
        image: ImageSource | null;
    }[];
    download_url: string | null;
}

export interface AppRequirementsData {
    items: string[];
    size_bytes: number | null;
    min_android: string;
}

export interface AppPermissionsData {
    items: { key: string; icon: string; title: string; text: string | null; text_lang?: LocaleCode }[];
    note: string | null;
    note_lang?: LocaleCode;
}

export interface AppReleasesData {
    releases: {
        version: string;
        version_code: number;
        released_at: string | null;
        size_bytes: number | null;
        sha256: string | null;
        min_android: string;
        changelog_html: string | null;
        is_current: boolean;
    }[];
    download_url: string | null;
}

export interface AppTroubleshootingData {
    items: {
        key: string;
        question: string;
        question_lang?: LocaleCode;
        answer: string;
        answer_lang?: LocaleCode;
    }[];
}

export interface ImpactReportsData {
    reports: {
        id: string;
        title: string;
        title_lang?: LocaleCode;
        year: number | null;
        url: string;
        size_bytes: number;
    }[];
}

export interface BrandAssetsData {
    usage_note: string | null;
    usage_note_lang?: LocaleCode;
    brand_name: string;
    logos: {
        key: 'light' | 'dark';
        preview: string;
        width: number | null;
        height: number | null;
        downloads: { format: string; url: string }[];
    }[];
    university: UniversityData;
}

export interface BrandColorsData {
    colors: { token: string; hex: string; name: string | null; rgb: string }[];
}

export interface OfficialDescriptionsData {
    programme_name: string | null;
    descriptions: { key: 'short' | 'medium' | 'long'; text: string; text_lang?: LocaleCode }[];
    boilerplates: { key: 'short' | 'long'; text: string; text_lang?: LocaleCode }[];
    facts: {
        company_name: string | null;
        name_ar: string | null;
        legal_form: string | null;
        founding_year: number | null;
        headquarters: string | null;
        website: string | null;
        press_email: string | null;
    };
}

export interface PressPhotosData {
    photos: { id: string; image: ImageSource; credit: string | null; download_url: string | null }[];
}

export interface FactSheetSectionData {
    url: string;
    generated_at: string;
}

/** Props of pages/public/FactSheet.vue (App\Http\Controllers\PublicSite\FactSheetController::sheet()). */
export interface FactSheetData {
    brand: { name: string; logo: string };
    programme: {
        name: string | null;
        short_name: string | null;
        description: string | null;
        description_lang?: LocaleCode;
    };
    company: {
        name: string | null;
        name_ar: string | null;
        legal_form: string | null;
        founding_year: number | null;
        headquarters: string | null;
        website: string | null;
        summary: string | null;
        summary_lang?: LocaleCode;
    };
    university: UniversityData;
    lead_faculty: { name: string; short_name: string | null } | null;
    agreement: { title: string; status: string; status_label: string; signed_at: string | null } | null;
    metrics: { key: string; label: string; value: number }[];
    showcase: boolean;
    contact: { email: string | null; press_email: string | null; phone: string | null; address: string | null };
    urls: { home: string; media_kit: string };
    generated_at: string;
}
