<?php

/*
|--------------------------------------------------------------------------
| ASR platform configuration
|--------------------------------------------------------------------------
|
| Application-level switches of the ASR platform (Université de Ghardaïa ×
| ALGERIANSOR COMMUNITY). Values an administrator edits at runtime live in
| the spatie/laravel-settings classes of app/Settings instead.
|
*/

return [

    'security' => [
        /*
         * Administrators must confirm two-factor authentication before using the admin panel.
         */
        'admin_two_factor_required' => (bool) env('ASR_ADMIN_2FA_REQUIRED', true),
    ],

    'privacy' => [
        /*
         * Version of the privacy policy and terms a member consents to at sign-up (stored on users.consent_version).
         * 2026-11.2: the notice gained the "Partner applications" and "Institutions" sections (members re-accept).
         */
        'consent_version' => '2026-11.2',

        /*
         * Days a deleted (soft-deleted) account is kept before it is purged for good.
         */
        'account_purge_after_days' => (int) env('ASR_ACCOUNT_PURGE_AFTER_DAYS', 30),

        /*
         * Public site (Phase 3). Each new processing has its own versioned consent; consent_version above is not
         * bumped because members' processing is unchanged.
         */
        'contact_consent_version' => '2026-11',
        'newsletter_consent_version' => '2026-11',
        'analytics_consent_version' => '2026-11',

        // Validity of the double opt-in link, and days an unconfirmed address is kept.
        'newsletter_confirmation_hours' => 48,
        'newsletter_pending_days' => 7,

        // Contact messages: handled messages are erased after this many days (open ones after twice as long);
        // soft-deleted messages are purged after contact_trash_days.
        'contact_retention_days' => (int) env('ASR_CONTACT_RETENTION_DAYS', 365),
        'contact_trash_days' => 30,

        // Raw anonymous funnel events.
        'conversion_retention_days' => 395,

        // "Last updated" date of the privacy and cookies notices; change it with every notice change.
        'policy_updated_at' => '2026-11-18',
    ],

    'registration' => [
        'max_causes' => 8,
        'max_skills' => 10,
    ],

    'uploads' => [
        'avatar_max_kb' => 2048,
        // Public site (Phase 3). The global ceiling (100 MB, the APK) is set in config/media-library.php and
        // config/livewire.php; each upload field keeps its own smaller limit.
        'site_image_max_kb' => 5120,
        'photo_max_kb' => 3072,
        'hero_video_max_kb' => 15360,
        'report_max_kb' => 20480,
        'apk_max_kb' => 102400,
    ],

    /*
     * Partner applications, invitations and retention (ADR-044, Law 18-07).
     */
    'partners' => [
        // Validity of the single-use invitation link e-mailed on approval.
        'invitation_expires_days' => (int) env('ASR_PARTNER_INVITATION_DAYS', 7),
        // Validity of the withdrawal link e-mailed with the acknowledgment.
        'withdraw_link_days' => 30,
        // Rejected applications are erased this many days after the decision.
        'rejected_retention_days' => (int) env('ASR_PARTNER_REJECTED_RETENTION_DAYS', 180),
        // Pending applications nobody reviewed expire after this many days.
        'pending_retention_days' => 365,
        // Contact details of approved applications are anonymised this many days after the approval.
        'approved_contact_retention_days' => 180,
        // Successful submissions per IP address and hour, and per e-mail address and day.
        'store_limit_per_hour' => 3,
        'store_limit_per_day_per_email' => 3,
        // Loose limit on every request of the form, per IP address and hour (throttle:partner-application).
        'request_limit_per_hour' => 20,
        'logo_max_kb' => 2048,
    ],

    'institutions' => [
        'logo_max_kb' => 2048,
    ],

    'alumni' => [
        // Earliest graduation year an administrator may record.
        'earliest_graduation_year' => 1970,
    ],

    /*
     * Public site, Landing v2 (Phase 3 contract §2.5).
     */
    'public_site' => [
        // Demo showcase content (database/data/showcase) is shown only in these environments.
        'showcase_environments' => ['local', 'demo'],
        // Raw "[TO FILL" placeholder text is shown only here; it is stripped everywhere else (demo included).
        'placeholder_environments' => ['local', 'testing'],
        // null = indexable in production only.
        'indexable' => env('ASR_SEO_INDEXABLE') === null ? null : (bool) env('ASR_SEO_INDEXABLE'),
        'page_cache_seconds' => 300,
        // Metrics below this value are not shown publicly.
        'min_public_metric' => 1,
        // Route name of each module's public page once the module exists (all "coming soon" in Phase 3).
        'module_routes' => [
            'community' => null,
            'events' => null,
            'initiatives' => null,
            'projects' => null,
            'incubator' => null,
            'talents' => null,
            'academy' => null,
            'messaging' => null,
            'gamification' => null,
            'partners' => null,
            'news' => null,
            'agreements' => null,
            'announcements' => null,
        ],
    ],

    // AVIF conversions (ignored when the image driver cannot write AVIF).
    'images' => [
        'avif' => (bool) env('ASR_IMAGES_AVIF', true),
    ],

    'seo' => [
        'og_font_family' => env('ASR_OG_FONT', 'IBM Plex Sans Arabic'),
        // Holds fonts.conf and the committed brand WOFF files used to render Open Graph images.
        'og_font_dir' => env('ASR_OG_FONT_DIR', resource_path('fonts/og')),
    ],

    'activity' => [
        // Activity entries of these logs are national-only (institution_id null), whoever acts (ADR P3-L).
        'platform_logs' => ['settings', 'website', 'newsletter', 'engagement'],
    ],

    // First-party conversion tracking (ADR P3-H): cookies are set only with analytics consent.
    'tracking' => [
        'consent_cookie' => 'asr_consent',
        'visitor_cookie' => 'asr_vid',
        'variant_cookie' => 'asr_hv',
        'visitor_cookie_days' => 180,
        'variant_cookie_days' => 30,
        'consent_cookie_days' => 180,
        'bot_pattern' => '/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|lighthouse|headless|curl|wget|python|monitor/i',
    ],

];
