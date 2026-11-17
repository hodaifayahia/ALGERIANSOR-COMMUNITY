<?php

/*
 * Head metadata of the public site (Phase 3 contract §5): page names used as title fallbacks and in breadcrumbs,
 * titles and descriptions of the legal pages, and the alternative text of Open Graph images.
 */
return [
    'pages' => [
        'home' => 'Home',
        'about' => 'About the programme',
        'app' => 'Android app',
        'for_students' => 'For students',
        'for_teachers' => 'For teachers',
        'for_partners' => 'For partners',
        'impact' => 'Impact',
        'media_kit' => 'Media kit',
        'contact' => 'Contact',
    ],

    'legal' => [
        'privacy' => [
            'title' => 'Privacy policy',
            'description' => 'The personal data the Algerian Social Responsibility platform processes, why, how long it is kept and your rights under Law 18-07.',
        ],
        'terms' => [
            'title' => 'Terms of use',
            'description' => 'The rules for using the Algerian Social Responsibility platform and its members’ accounts.',
        ],
        'cookies' => [
            'title' => 'Cookies',
            'description' => 'Everything the platform stores in your browser: what it is for, how long it lasts and when your consent is needed.',
        ],
    ],

    'og' => [
        'alt' => ':title — :site',
    ],
];
