<?php

/*
 * Public site settings page and conversion funnel report (Phase 3 contract §7, §9.2).
 */
return [
    'settings' => [
        'navigation' => 'Réglages du site public',
        'title' => 'Réglages du site public',
        'subheading' => 'Description pour les moteurs de recherche, indexation, mesure sans pistage, test de la page d’accueil et textes du pied de page.',
        'sections' => [
            'seo' => [
                'heading' => 'Moteurs de recherche',
                'description' => 'La description utilisée quand une page n’a pas la sienne, et l’autorisation d’indexer le site.',
            ],
            'analytics' => [
                'heading' => 'Mesure d’audience',
                'description' => 'Une mesure interne sans outil tiers : des comptages anonymes, et un identifiant de visiteur créé seulement avec son accord.',
            ],
            'experiment' => [
                'heading' => 'Test de la page d’accueil',
                'description' => 'Afficher une seule version du titre et du bouton d’inscription, ou répartir les visiteurs entre les deux versions pour les comparer.',
            ],
            'app' => [
                'heading' => 'Application Android',
                'description' => 'Le lien de l’application sur Google Play, une fois qu’elle y est publiée.',
            ],
            'footer' => [
                'heading' => 'Pied de page',
                'description' => 'Les deux textes de présentation affichés en bas de chaque page publique.',
            ],
        ],
        'fields' => [
            'default_meta_description' => 'Description par défaut pour les moteurs de recherche',
            'indexable' => 'Autoriser les moteurs de recherche à indexer le site',
            'analytics_enabled' => 'Activer la mesure interne',
            'hero_experiment_mode' => 'Mode d’affichage',
            'hero_active_variant' => 'Version affichée',
            'play_store_url' => 'Lien Google Play',
            'footer_about' => 'Présentation du pied de page',
            'footer_partnership' => 'Texte du partenariat dans le pied de page',
        ],
        'helpers' => [
            'indexable' => 'Ne s’applique qu’en production (ou là où la configuration du serveur l’autorise) ; ailleurs, les pages restent non indexables.',
            'analytics_enabled' => 'Désactivée, aucun événement n’est enregistré et la fenêtre de consentement ne s’affiche pas.',
            'hero_experiment_mode' => 'En mode réparti, chaque visiteur voit une des deux versions au hasard ; elle n’est mémorisée qu’avec son accord.',
            'hero_active_variant' => 'La version que tout le monde voit en mode version unique.',
        ],
        'variants' => [
            'a' => 'Version A',
            'b' => 'Version B',
        ],
        'actions' => [
            'default_og_image' => 'Modifier l’image de partage par défaut',
            'funnel' => 'Voir le rapport de conversion',
        ],
        'validation' => [
            'play_store_host' => 'Le lien doit être une page de play.google.com.',
        ],
    ],

    'funnel' => [
        'navigation' => 'Rapport de conversion',
        'title' => 'Rapport de conversion',
        'subheading' => 'De la visite du site public à l’inscription et à l’activation, en comptages anonymes uniquement.',
        'range' => [
            'heading' => 'Période',
            'description' => 'Les deux dates sont incluses ; les chiffres sont actualisés toutes les dix minutes.',
            'from' => 'Du',
            'until' => 'Au',
        ],
        'funnels' => [
            'join' => [
                'heading' => 'Inscription',
                'description' => 'Visites des pages publiques, clics sur « Rejoindre », comptes créés, puis membres activés.',
            ],
            'app' => [
                'heading' => 'Application Android',
                'description' => 'Visites de la page de l’application, téléchargements de l’APK, puis connexions depuis l’application.',
            ],
            'partners' => [
                'heading' => 'Partenariats',
                'description' => 'Clics sur « Devenir partenaire », puis demandes de partenariat reçues.',
            ],
            'newsletter' => [
                'heading' => 'Lettre d’information',
                'description' => 'Clics sur l’inscription, inscriptions enregistrées, puis confirmées.',
            ],
        ],
        'steps' => [
            'page_views' => 'Visites des pages publiques',
            'cta_join' => 'Clics sur « Rejoindre »',
            'sign_ups' => 'Comptes créés',
            'activated' => 'Membres activés',
            'app_page_views' => 'Visites de la page de l’application',
            'apk_downloads' => 'Téléchargements de l’APK',
            'app_logins' => 'Connexions depuis l’application',
            'cta_become_partner' => 'Clics sur « Devenir partenaire »',
            'partner_applications' => 'Demandes de partenariat',
            'cta_newsletter' => 'Clics sur l’inscription à la lettre',
            'newsletter_subscribed' => 'Inscriptions enregistrées',
            'newsletter_confirmed' => 'Inscriptions confirmées',
        ],
        'rate_hint' => 'Taux par rapport à l’étape précédente',
        'app_logins_pending' => 'Ce chiffre sera disponible avec l’application Android.',
        'contact' => [
            'heading' => 'Messages de contact',
            'description' => 'Messages envoyés par le formulaire de contact pendant la période.',
        ],
        'referrers' => [
            'heading' => 'Principaux sites référents',
        ],
        'utm_sources' => [
            'heading' => 'Principales sources de campagne',
        ],
        'empty' => 'Aucune donnée pour cette période.',
        'ab' => [
            'heading' => 'Comparaison des versions de la page d’accueil',
            'description' => 'Les comptes créés par version ne sont comptés que pour les visiteurs ayant accepté la mesure.',
            'variant' => 'Version',
            'impressions' => 'Affichages',
            'joins' => 'Clics sur « Rejoindre »',
            'ctr' => 'Taux de clic',
            'sign_ups' => 'Comptes créés',
        ],
        'privacy_note' => 'Ce rapport n’enregistre aucune adresse IP ni aucun identifiant d’utilisateur : les événements sont anonymes, l’identifiant de visiteur n’existe qu’avec son accord et les événements sont effacés à la fin de leur durée de conservation.',
    ],
];
