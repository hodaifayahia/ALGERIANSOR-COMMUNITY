/**
 * Shared Inertia props (App\Http\Middleware\HandleInertiaRequests, contract §5) and common page types.
 */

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

export interface AuthUser {
    uuid: string;
    name: string;
    name_ar: string;
    display_name: string;
    initials: string;
    email: string;
    avatar_url: string | null;
    role: 'admin' | 'teacher' | 'student' | null;
    home_url: string;
    email_verified: boolean;
    status: 'pending' | 'active' | 'suspended' | 'rejected';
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
}

export interface SelectOption<TValue extends string | number = string> {
    value: TValue;
    label: string;
    description?: string | null;
    disabled?: boolean;
}
