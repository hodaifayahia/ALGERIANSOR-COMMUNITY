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
         */
        'consent_version' => '2026-11',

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

];
