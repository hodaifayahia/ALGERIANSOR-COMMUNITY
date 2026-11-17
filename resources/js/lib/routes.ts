/**
 * Paths of the Fortify and Core routes used by the Inertia pages (Fortify's default paths, no prefix: auth pages
 * stay unprefixed and session-based, Phase 3 contract P3-A).
 *
 * Public pages are localized (`/about`, `/fr/about`, `/en/about`): links to them come from the shared prop
 * `site.urls` (usePublicSite), which holds the URLs of the current locale. `home`, `privacy` and `terms` below are
 * the Arabic (unprefixed) URLs, kept for the account pages and Phase 1–2 pages that are not localized.
 * Panel URLs are not listed: they come from the server (`auth.user.home_url`) and must be opened with a plain
 * link, because the panels are not Inertia pages.
 */
export const routes = {
    home: '/',
    login: '/login',
    logout: '/logout',
    register: '/register',
    forgotPassword: '/forgot-password',
    resetPassword: '/reset-password',
    verificationSend: '/email/verification-notification',
    twoFactorChallenge: '/two-factor-challenge',
    confirmPassword: '/user/confirm-password',
    privacy: '/privacy',
    terms: '/terms',
    partnerApply: '/partners/apply',
} as const;
