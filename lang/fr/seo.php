<?php

/*
 * Head metadata of the public site (Phase 3 contract §5): page names used as title fallbacks and in breadcrumbs,
 * titles and descriptions of the legal pages, and the alternative text of Open Graph images.
 */
return [
    'pages' => [
        'home' => 'Accueil',
        'about' => 'Le programme',
        'app' => 'Application Android',
        'for_students' => 'Étudiants',
        'for_teachers' => 'Enseignants',
        'for_partners' => 'Partenaires',
        'impact' => 'Impact',
        'media_kit' => 'Kit média',
        'contact' => 'Contact',
    ],

    'legal' => [
        'privacy' => [
            'title' => 'Politique de confidentialité',
            'description' => 'Les données personnelles traitées par la plateforme Responsabilité Sociale Algérienne, leurs finalités, leurs durées de conservation et vos droits au titre de la loi 18-07.',
        ],
        'terms' => [
            'title' => 'Conditions d’utilisation',
            'description' => 'Les règles d’utilisation de la plateforme Responsabilité Sociale Algérienne et des comptes de ses membres.',
        ],
        'cookies' => [
            'title' => 'Cookies',
            'description' => 'Tout ce que la plateforme enregistre dans votre navigateur : sa finalité, sa durée et quand votre accord est nécessaire.',
        ],
    ],

    'og' => [
        'alt' => ':title — :site',
    ],
];
