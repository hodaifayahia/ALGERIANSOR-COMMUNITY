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

        /*
         * Content-Security-Policy of every web and API response (Phase 9 contract §7.1, ADR P9-F): first-party only.
         * Scripts need 'unsafe-inline' and 'unsafe-eval' for Livewire, Alpine and Filament (documented trade-off).
         * In the local environment SecurityHeaders adds the Vite dev server origin read from public/hot.
         */
        'csp' => [
            'default-src' => "'self'",
            'script-src' => "'self' 'unsafe-inline' 'unsafe-eval'",
            'style-src' => "'self' 'unsafe-inline'",
            'img-src' => "'self' data: blob:",
            'font-src' => "'self' data:",
            'connect-src' => "'self'",
            'media-src' => "'self' blob:",
            'object-src' => "'none'",
            'base-uri' => "'self'",
            'form-action' => "'self'",
            'frame-ancestors' => "'self'",
        ],

        // Strict-Transport-Security, sent only in production over HTTPS.
        'hsts_max_age' => 31536000,
    ],

    // Database search of the panels (Phase 9 contract §6.1, ADR P9-A): plain LIKE on whitelisted columns.
    'search' => [
        'min_length' => 2,
        'max_length' => 100,
        'preview_size' => 5,
        'per_page' => 20,
        'topbar_limit' => 3,
    ],

    // Admin dashboard insights (Phase 9 contract §6.2, ADR P9-D), cached per institution view.
    'insights' => [
        'cache_ttl' => 600,
        'sparkline_months' => 6,
        'trend_months' => 12,
    ],

    // Minimal mobile API /api/v1 (Phase 9 contract §8.3, ADR P9-G/H).
    'api' => [
        'token_ttl_days' => 90,
        'per_minute' => 60,
        'login_per_minute' => 5,
        'login_per_minute_per_ip' => 20,
        'login_per_minute_per_email' => 10,
        'devices_max' => 10,
        'notifications_per_page' => 20,
        'notifications_max_per_page' => 50,
    ],

    // Android app, a Capacitor shell (Phase 10 contract §10, ADR-125): package id and the signing certificates'
    // SHA-256 fingerprints published in /.well-known/assetlinks.json (App Links).
    'mobile' => [
        'app_id' => env('ASR_APP_ID') ?: 'dz.univghardaia.asr',
        'sha256_fingerprints' => array_values(array_filter(array_map('trim', explode(',', (string) env('ASR_ANDROID_SHA256', ''))))),
    ],

    // Push notifications through FCM HTTP v1 (ADR-127): disabled while no service-account JSON is configured.
    'push' => [
        'fcm' => [
            'credentials' => env('ASR_FCM_CREDENTIALS'),
            'project_id' => env('ASR_FCM_PROJECT_ID'),
            'timeout' => 10,
        ],
    ],

    // Help centre (Phase 11 contract §6.5, ADR-131): versioned Markdown in resources/help.
    'help' => [
        'search_max_results' => 20,
        'query_max_length' => 100,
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
            'events' => 'events.index',
            'initiatives' => null,
            'projects' => 'projects.index',
            'incubator' => 'incubator.index',
            'talents' => 'talents.index',
            'academy' => null,
            'messaging' => null,
            'gamification' => null,
            'partners' => null,
            'news' => 'news.index',
            'agreements' => null,
            'announcements' => null,
        ],
    ],

    // AVIF conversions (ignored when the image driver cannot write AVIF).
    'images' => [
        'avif' => (bool) env('ASR_IMAGES_AVIF', true),
    ],

    'seo' => [
        'og_font_family' => env('ASR_OG_FONT', 'Noto Sans Arabic'),
        // Holds fonts.conf and the committed brand WOFF2 files used to render Open Graph images.
        'og_font_dir' => env('ASR_OG_FONT_DIR', resource_path('fonts/og')),
    ],

    'activity' => [
        // Activity entries of these logs are national-only (institution_id null), whoever acts (ADR P3-L).
        'platform_logs' => ['settings', 'website', 'newsletter', 'engagement'],
    ],

    /*
     * Community (Phase 4 contract §3). Text limits count plain characters (tags excluded). `attachment_mimes` are
     * file extensions (validation `mimes:`); Post::attachmentMimeTypes() maps them to MIME types.
     */
    'community' => [
        'per_page' => 15,
        'max_per_page' => 150,
        // Top-level comments shown per "load more" step on a post (Phase 9 contract §7.6), clamped to 500.
        'comments_per_page' => 20,
        'new_posts_poll_seconds' => 60,
        'pinned_per_space' => 3,
        'title_max' => 160,
        'post_body_max' => 20000,
        'comment_body_max' => 3000,
        'space_description_max' => 1000,
        'space_rules_max' => 3000,
        'poll_options_min' => 2,
        'poll_options_max' => 10,
        'poll_option_max' => 200,
        'poll_max_days' => 90,
        'mentions_max' => 10,
        'attachments_max_files' => 5,
        'attachment_max_kb' => 10240,
        'attachment_mimes' => ['pdf', 'docx', 'pptx', 'xlsx', 'odt', 'jpeg', 'png', 'webp'],
        'cover_max_kb' => 4096,
        'popular_window_days' => 7,
        'report_retention_days' => 180,
        // Per member: CommunityRateLimits::hit() (`community:{bucket}:{user id}`) and throttle:community-files.
        'limits' => [
            'posts_per_hour' => 10,
            'comments_per_hour' => 60,
            'reports_per_hour' => 20,
            'reactions_per_minute' => 60,
            'invitations_per_hour' => 50,
            'downloads_per_minute' => 60,
        ],
    ],

    // Messaging (Phases 5-6 contract §3, ADR P56-C/D). The attachment size and the student-to-student toggle live in
    // MessagingSettings. Limits per member: `messaging:{bucket}:{user id}` and throttle:messaging-files.
    'messaging' => [
        'group_max_participants' => 50,
        'edit_window_minutes' => 15,
        'body_max' => 4000,
        'attachments_max_files' => 4,
        'attachment_mimes' => ['jpeg', 'png', 'webp', 'pdf'],
        'page_size' => 30,
        'title_max' => 120,
        'limits' => [
            'messages_per_minute' => 20,
            'conversations_per_hour' => 20,
            'reports_per_hour' => 20,
            'downloads_per_minute' => 60,
        ],
    ],

    // Announcements (ADR P56-I): attachments on the private disk, served by throttle:announcement-files.
    'announcements' => [
        'title_max' => 160,
        'body_max' => 20000,
        'attachments_max_files' => 5,
        'attachment_max_kb' => 10240,
        'attachment_mimes' => ['pdf', 'docx', 'pptx', 'xlsx', 'jpeg', 'png', 'webp'],
        'dashboard_limit' => 5,
        'downloads_per_minute' => 60,
    ],

    // Events (ADR P56-J/K).
    'events' => [
        'title_max' => 160,
        'description_max' => 20000,
        'reminder_hours' => 24,
        'public_limit' => 24,
        'limits' => [
            'registrations_per_hour' => 30,
            'check_ins_per_minute' => 60,
        ],
    ],

    // Volunteering (ADR P56-L).
    'volunteering' => [
        'max_hours_per_entry' => 12,
        'description_max' => 1000,
    ],

    // SRFP projects (Phase 7): attachments on the private disk, served by throttle:project-files. Votes:
    // `projects:votes:{user id}`.
    'projects' => [
        'title_max' => 160,
        'summary_max' => 500,
        'text_max' => 5000,
        'attachments_max_files' => 5,
        'attachment_mimes' => ['pdf', 'docx', 'pptx', 'xlsx', 'jpeg', 'png', 'webp'],
        'voting_max_days' => 30,
        'public_limit' => 24,
        'limits' => [
            'votes_per_minute' => 30,
            'downloads_per_minute' => 60,
        ],
    ],

    // MFI incubator (Phase 7): evidence files on the private disk, served by throttle:incubator-files. Feedback:
    // `incubator:feedback:{user id}`.
    'incubator' => [
        'canvas_block_max' => 2000,
        'notes_max' => 5000,
        'feedback_max' => 2000,
        'evidence_max_files' => 3,
        'evidence_max_kb' => 10240,
        'evidence_mimes' => ['pdf', 'docx', 'pptx', 'jpeg', 'png', 'webp'],
        'public_limit' => 24,
        'limits' => [
            'feedback_per_hour' => 30,
            'downloads_per_minute' => 60,
        ],
    ],

    // Talent profiles (Phase 8, ADR P8-B): portfolio files on the private disk, served by throttle:talent-files.
    'talents' => [
        'headline_max' => 120,
        'bio_max' => 2000,
        'skills_max' => 15,
        'skill_max' => 40,
        'links_max' => 5,
        'link_label_max' => 60,
        'link_url_max' => 255,
        'portfolio_max_files' => 5,
        'portfolio_max_kb' => 5120,
        'portfolio_mimes' => ['pdf', 'jpeg', 'png', 'webp'],
        'per_page' => 12,
        'public_limit' => 48,
        'limits' => [
            'downloads_per_minute' => 60,
        ],
    ],

    // Agreements registry (Phase 8, ADR P8-D): signed PDFs on the private disk, served by throttle:agreement-files.
    'agreements' => [
        'agreement_document_max_kb' => 10240,
        'limits' => [
            'downloads_per_minute' => 60,
        ],
    ],

    // News (Phase 8, ADR P8-F): platform-level public articles.
    'news' => [
        'title_max' => 200,
        'excerpt_max' => 500,
        'slug_max' => 160,
        'body_max' => 50000,
        'per_page' => 12,
        'related' => 3,
    ],

    // Newsletter sending (Phase 8, ADR P8-G): chunked Bus batch, `newsletter-send:{user id}` (3 per hour).
    'newsletter' => [
        'subject_max' => 200,
        'body_max' => 100000,
        'chunk_size' => 100,
        'sends_per_hour' => 3,
    ],

    // Recognition (Phase 8, ADR P8-H/I/J): points per source (volunteer_hours = per approved hour; 0 = not awarded).
    'recognition' => [
        'points' => [
            'event_attended' => 10,
            'volunteer_hours' => 5,
            'project_accepted' => 50,
            'best_answer' => 15,
        ],
        'leaderboard_size' => 20,
        'reason_max' => 255,
    ],

    // Certificates (Phase 8, ADR P8-K): public verification throttled per IP by `certificate-verify`.
    'certificates' => [
        'verify_per_minute' => 30,
        'revocation_reason_max' => 255,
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
