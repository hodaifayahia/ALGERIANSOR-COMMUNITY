/**
 * Shared Inertia props (App\Http\Middleware\HandleInertiaRequests, contract §5) and common page types.
 */

import type { SharedSite } from './public';

export type * from './public';

export type LocaleCode = 'ar' | 'fr' | 'en';

export type TextDirection = 'rtl' | 'ltr';

export interface AppLocaleOption {
    code: LocaleCode;
    native_name: string;
    direction: TextDirection;
    /** `GET /locale/{code}` (locale.switch). */
    url: string;
}

export interface SharedApp {
    name: string;
    short_name: string;
    tagline: string;
    locale: LocaleCode;
    direction: TextDirection;
    locales: AppLocaleOption[];
}

/** The member's institution (ADR-041); null for national administrators and partners. */
export interface AuthUserInstitution {
    uuid: string;
    /** Translated name in the current locale. */
    name: string;
    short_name: string | null;
}

export interface AuthUser {
    uuid: string;
    name: string;
    name_ar: string;
    display_name: string;
    initials: string;
    email: string;
    avatar_url: string | null;
    role: 'admin' | 'institution_admin' | 'teacher' | 'student' | 'partner' | null;
    home_url: string;
    email_verified: boolean;
    status: 'pending' | 'active' | 'suspended' | 'rejected';
    institution: AuthUserInstitution | null;
}

export interface SharedFlash {
    success: string | null;
    error: string | null;
    status: string | null;
}

export interface SharedBranding {
    logo: {
        src: string;
        webp: string | null;
        dark: string | null;
    };
    colors: {
        primary: string;
        secondary: string;
        accent: string;
    };
}

export interface SharedProps {
    [key: string]: unknown;
    app: SharedApp;
    auth: {
        user: AuthUser | null;
    };
    flash: SharedFlash;
    branding: SharedBranding;
    /** Public site chrome (Phase 3 contract §4.4). */
    site: SharedSite;
}

export interface SelectOption<TValue extends string | number = string> {
    value: TValue;
    label: string;
    description?: string | null;
    disabled?: boolean;
}
