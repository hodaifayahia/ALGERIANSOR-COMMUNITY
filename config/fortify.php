<?php

use Laravel\Fortify\Features;

return [

    /*
    |--------------------------------------------------------------------------
    | Fortify Guard
    |--------------------------------------------------------------------------
    |
    | Here you may specify which authentication guard Fortify will use while
    | authenticating users. This value should correspond with one of your
    | guards that is already present in your "auth" configuration file.
    |
    */

    'guard' => 'web',

    /*
    |--------------------------------------------------------------------------
    | Fortify Password Broker
    |--------------------------------------------------------------------------
    |
    | Here you may specify which password broker Fortify can use when a user
    | is resetting their password. This configured value should match one
    | of your password brokers setup in your "auth" configuration file.
    |
    */

    'passwords' => 'users',

    /*
    |--------------------------------------------------------------------------
    | Username / Email
    |--------------------------------------------------------------------------
    |
    | Members sign in with their (university) e-mail address. Forgot password
    | and reset password requests use the same `email` field.
    |
    */

    'username' => 'email',

    'email' => 'email',

    /*
    |--------------------------------------------------------------------------
    | Lowercase Usernames
    |--------------------------------------------------------------------------
    |
    | E-mail addresses are lowercased before they are saved and before a
    | sign-in attempt, so "Amina@Univ-Ghardaia.dz" finds the same account.
    |
    */

    'lowercase_usernames' => true,

    /*
    |--------------------------------------------------------------------------
    | Home Path
    |--------------------------------------------------------------------------
    |
    | `/dashboard` (route `dashboard`) sends every member to their own home:
    | the verification notice, the pending page or the panel of their role
    | (User::homeUrl()). The ASR responses in app/Http/Responses use
    | homeUrl() directly; this path is the fallback of Fortify's own ones.
    |
    */

    'home' => '/dashboard',

    /*
    |--------------------------------------------------------------------------
    | Fortify Routes Prefix / Subdomain
    |--------------------------------------------------------------------------
    |
    | Here you may specify which prefix Fortify will assign to all the routes
    | that it registers with the application. If necessary, you may change
    | subdomain under which all of the Fortify routes will be available.
    |
    */

    'prefix' => '',

    'domain' => null,

    /*
    |--------------------------------------------------------------------------
    | Fortify Routes Middleware
    |--------------------------------------------------------------------------
    |
    | The `web` group sets the locale (SetLocale) and shares the Inertia props
    | (HandleInertiaRequests) of the authentication pages.
    |
    */

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Named limiters defined in App\Providers\FortifyServiceProvider. The same
    | provider also throttles registration (`registration`), password reset
    | link requests (`password-reset-link`) and password confirmation
    | (`password-confirmation`), which Fortify does not limit.
    | `verification` throttles the verification link and its resending.
    |
    */

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
        'verification' => '6,1',
    ],

    /*
    |--------------------------------------------------------------------------
    | Register View Routes
    |--------------------------------------------------------------------------
    |
    | The views are Inertia pages (resources/js/pages/auth/*), bound in
    | App\Providers\FortifyServiceProvider.
    |
    */

    'views' => true,

    /*
    |--------------------------------------------------------------------------
    | Passkeys
    |--------------------------------------------------------------------------
    |
    | Passkeys are not enabled yet (the passkeys table is kept for later).
    | These settings take effect once Features::passkeys() is switched on.
    |
    */

    'passkeys' => [
        'relying_party_id' => parse_url(config('app.url'), PHP_URL_HOST),
        'allowed_origins' => [config('app.url')],
        'timeout' => 60000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Profile information and passwords are edited in the Filament profile
    | page, so Fortify's updateProfileInformation and updatePasswords features
    | stay off. Two-factor authentication is managed on the Filament Security
    | page (App\Filament\Shared\Pages\Security) with Fortify's action classes.
    |
    */

    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
