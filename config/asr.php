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
    ],

    'registration' => [
        'max_causes' => 8,
        'max_skills' => 10,
    ],

    'uploads' => [
        'avatar_max_kb' => 2048,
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

];
