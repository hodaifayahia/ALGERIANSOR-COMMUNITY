<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | The public site and the authentication pages are rendered on the server
    | for SEO and a fast first paint (master prompt §2, §8). The rendering
    | service is started with `php artisan inertia:start-ssr` after
    | `npm run build` (which builds bootstrap/ssr/ssr.js). While no bundle
    | exists, or the service is down, pages fall back to client rendering.
    |
    */

    'ssr' => [

        'enabled' => (bool) env('INERTIA_SSR_ENABLED', true),

        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),

        'ensure_bundle_exists' => (bool) env('INERTIA_SSR_ENSURE_BUNDLE_EXISTS', true),

        // 'bundle' => base_path('bootstrap/ssr/ssr.js'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Page components live in resources/js/pages (lowercase, see
    | docs/architecture/phase-1-contract.md §5). Runtime checks stay off:
    | the compiled bundle, not the source tree, is what production serves.
    |
    */

    'ensure_pages_exist' => false,

    'page_paths' => [

        resource_path('js/pages'),

    ],

    'page_extensions' => [

        'ts',
        'vue',

    ],

    'use_script_element_for_initial_page' => (bool) env('INERTIA_USE_SCRIPT_ELEMENT_FOR_INITIAL_PAGE', false),

    /*
    |--------------------------------------------------------------------------
    | Testing
    |--------------------------------------------------------------------------
    |
    | `assertInertia()->component(...)` fails when the page component file is
    | missing from resources/js/pages.
    |
    */

    'testing' => [

        'ensure_pages_exist' => true,

        'page_paths' => [

            resource_path('js/pages'),

        ],

        'page_extensions' => [

            'ts',
            'vue',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Browser History
    |--------------------------------------------------------------------------
    |
    | Inertia keeps each visited page, props included, in the browser history,
    | and Back restores it without asking the server. Encrypted entries become
    | unreadable once Inertia::clearHistory() discards the key, which keeps
    | Back from showing a signed-out member's pages on a shared computer.
    | Browsers only encrypt in a secure context (HTTPS or localhost) and
    | Inertia visits stop working without it, so the default follows APP_URL.
    |
    */

    'history' => [

        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', str_starts_with(strtolower((string) env('APP_URL', '')), 'https://')),

    ],

];
