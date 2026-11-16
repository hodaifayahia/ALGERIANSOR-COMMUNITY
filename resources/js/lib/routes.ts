/**
 * Paths of the Fortify and Core routes used by the Inertia pages (Fortify's default paths, no prefix).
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
