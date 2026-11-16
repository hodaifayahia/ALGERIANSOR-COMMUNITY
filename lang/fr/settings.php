<?php

return [

    /*
    | Names of the settings groups (App\Settings\*::group()), e.g. to label `settings` activity log entries.
    */
    'groups' => [
        'general' => 'Paramètres généraux',
        'branding' => 'Identité visuelle',
        'homepage' => 'Page d’accueil',
        'registration' => 'Inscriptions',
        'features' => 'Modules',
    ],

    /*
    | Navigation labels, titles and subheadings of the settings pages.
    */
    'pages' => [
        'general' => [
            'navigation' => 'Paramètres généraux',
            'title' => 'Paramètres généraux',
            'subheading' => 'Nom et logo de la plateforme, coordonnées et liens vers les réseaux sociaux.',
        ],
        'branding' => [
            'navigation' => 'Identité visuelle',
            'title' => 'Identité visuelle',
            'subheading' => 'Les couleurs de la plateforme, sur le site public comme dans les trois espaces de gestion.',
        ],
        'homepage' => [
            'navigation' => 'Page d’accueil',
            'title' => 'Page d’accueil',
            'subheading' => 'Textes de la bannière d’accueil et sections facultatives de la page d’accueil du site.',
        ],
        'registration' => [
            'navigation' => 'Inscriptions',
            'title' => 'Paramètres d’inscription',
            'subheading' => 'Qui peut créer un compte, avec quelle adresse e-mail, et quand l’accord de l’administration est requis.',
        ],
        'features' => [
            'navigation' => 'Modules',
            'title' => 'Activation des modules',
            'subheading' => 'Activez ou désactivez les modules de la plateforme. Un module désactivé disparaît des menus et des pages pour tout le monde ; ses données sont conservées.',
        ],
    ],

    'common' => [
        'translation_attribute' => ':field (:locale)',
    ],

    'notifications' => [
        'saved' => 'Paramètres enregistrés.',
    ],

    'general' => [
        'sections' => [
            'identity' => [
                'heading' => 'Identité de la plateforme',
                'description' => 'Nom complet, nom court et slogan en arabe, en français et en anglais. Le texte arabe est obligatoire ; il s’affiche à la place de toute traduction laissée vide.',
            ],
            'contact' => [
                'heading' => 'Coordonnées',
                'description' => 'Affichées dans le pied de page du site et sur la page de contact.',
            ],
            'social' => [
                'heading' => 'Réseaux sociaux',
                'description' => 'Liens des icônes du pied de page. Laissez un champ vide pour masquer l’icône. Seuls les liens sécurisés (https) vers le site officiel de chaque réseau sont acceptés.',
            ],
            'brand_assets' => [
                'heading' => 'Logo et icône du navigateur',
                'description' => 'Images publiques. Laissez un champ vide pour utiliser le logo d’origine fourni avec la plateforme. Une image remplacée ou retirée est supprimée du serveur après l’enregistrement.',
            ],
        ],
        'fields' => [
            'site_name' => 'Nom de la plateforme',
            'site_short_name' => 'Nom court',
            'tagline' => 'Slogan',
            'contact_email' => 'E-mail de contact',
            'contact_phone' => 'Téléphone',
            'address' => 'Adresse',
            'logo_light_path' => 'Logo pour fonds clairs',
            'logo_dark_path' => 'Logo pour fonds sombres',
            'favicon_path' => 'Icône du navigateur',
        ],
        'helpers' => [
            'contact_phone' => 'De préférence au format international, par exemple +213 29 00 00 00.',
            'logo_light_path' => 'Image PNG, WebP ou JPEG de 2 Mo au maximum. Un PNG à fond transparent est conseillé.',
            'logo_dark_path' => 'Version claire du logo, affichée en mode sombre. Facultatif.',
            'favicon_path' => 'Image PNG carrée d’au moins 32 pixels de côté (512 × 512 conseillé), de 512 Ko au maximum.',
        ],
        'social' => [
            'email' => 'E-mail',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'x' => 'X (anciennement Twitter)',
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
        ],
        'social_placeholders' => [
            'youtube' => 'https://www.youtube.com/@…',
            'facebook' => 'https://www.facebook.com/…',
            'x' => 'https://x.com/…',
            'instagram' => 'https://www.instagram.com/…',
            'tiktok' => 'https://www.tiktok.com/@…',
        ],
        'validation' => [
            'social_host' => 'Saisissez un lien sécurisé (https) vers le site officiel de :network.',
            'asset_path' => 'Ce fichier ne peut pas être utilisé ici. Téléversez de nouveau l’image.',
        ],
    ],

    'branding' => [
        'sections' => [
            'colors' => [
                'heading' => 'Couleurs de l’identité',
                'description' => 'Chaque couleur donne une gamme de onze nuances (de 50 à 950) utilisée pour les boutons, les liens et les badges, sur le site public comme dans les espaces de gestion.',
            ],
            'preview' => [
                'heading' => 'Aperçu',
                'description' => 'Les nuances que le thème tirera de chaque couleur, et la mesure exacte, selon les critères WCAG, de la lisibilité du texte écrit dessus. L’aperçu se met à jour à chaque modification, avant l’enregistrement.',
            ],
        ],
        'fields' => [
            'primary_color' => [
                'label' => 'Couleur principale',
                'helper' => 'Boutons principaux, liens et éléments actifs. Elle correspond à la nuance 600 de sa gamme. Par défaut, le turquoise.',
            ],
            'secondary_color' => [
                'label' => 'Couleur secondaire',
                'helper' => 'Messages de réussite et états positifs. Elle correspond à la nuance 700 de sa gamme. Par défaut, le vert palmier.',
            ],
            'accent_color' => [
                'label' => 'Couleur d’accent',
                'helper' => 'Alertes et mises en valeur. Elle correspond à la nuance 500 de sa gamme et se lit avec un texte foncé. Par défaut, l’ocre.',
            ],
        ],
        'validation' => [
            'hex' => 'Saisissez la couleur au format hexadécimal, un # suivi de six caractères, par exemple #0E7C86.',
        ],
        'preview' => [
            'scale' => 'Nuances de « :color », de 50 à 950',
            'anchor' => 'couleur choisie',
            'invalid' => 'Saisissez une couleur valide pour afficher l’aperçu.',
            'sample' => 'Bouton d’exemple',
            'text' => [
                'white' => 'du texte blanc',
                'dark' => 'du texte foncé',
            ],
            'contrast' => 'Contraste :text sur la nuance :shade',
            'levels' => [
                'aaa' => 'Excellent (AAA)',
                'aa' => 'Conforme (AA)',
                'aa_large' => 'Grands textes uniquement',
                'fail' => 'Insuffisant',
            ],
            'warnings' => [
                'white' => 'Un texte blanc sur « :color » reste en dessous du contraste minimal (4,5 pour 1). Choisissez une couleur plus foncée pour qu’il reste lisible.',
                'dark' => 'Un texte foncé sur « :color » reste en dessous du contraste minimal (4,5 pour 1). Choisissez une couleur plus claire pour qu’il reste lisible.',
            ],
        ],
        'actions' => [
            'reset' => [
                'label' => 'Rétablir les couleurs par défaut',
                'modal_heading' => 'Rétablir les couleurs par défaut ?',
                'modal_description' => 'Les trois couleurs reprendront immédiatement celles de l’identité d’origine de la plateforme : turquoise, vert palmier et ocre.',
                'submit' => 'Rétablir',
            ],
        ],
        'notifications' => [
            'reset' => 'Les couleurs par défaut ont été rétablies.',
        ],
    ],

    'homepage' => [
        'sections' => [
            'hero' => [
                'heading' => 'Bannière d’accueil',
                'description' => 'Ce que le visiteur voit en premier : un titre qui présente la plateforme en une phrase, une accroche et les libellés des deux boutons d’appel à l’action. Le texte arabe est obligatoire ; il s’affiche à la place de toute traduction laissée vide.',
            ],
            'blocks' => [
                'heading' => 'Sections facultatives',
                'description' => 'Affichez ou masquez les sections facultatives de la page d’accueil.',
            ],
        ],
        'fields' => [
            'hero_title' => 'Titre principal',
            'hero_subtitle' => 'Accroche',
            'hero_primary_cta' => 'Libellé du bouton principal',
            'hero_secondary_cta' => 'Libellé du bouton secondaire',
            'show_values_block' => 'Section des valeurs (verset et hadith)',
            'show_live_counters' => 'Compteurs en direct',
        ],
        'helpers' => [
            'show_values_block' => 'Affiche vers la fin de la page, en calligraphie arabe, le verset de la sourate Al-Ma’ida sur l’entraide dans le bien et la piété, ainsi que le hadith comparant les croyants à un édifice.',
            'show_live_counters' => 'Affiche dans la bannière d’accueil le nombre de membres, d’heures de bénévolat vérifiées et d’initiatives, mis à jour automatiquement.',
        ],
    ],

    'registration' => [
        'sections' => [
            'access' => [
                'heading' => 'Ouverture des inscriptions',
                'description' => 'Décidez si la plateforme accepte de nouvelles demandes d’inscription.',
            ],
            'domains' => [
                'heading' => 'Domaines des adresses e-mail',
                'description' => 'Réservez par exemple les inscriptions aux adresses universitaires.',
            ],
            'approval' => [
                'heading' => 'Validation par l’administration',
                'description' => 'Le compte d’un étudiant est activé dès la confirmation de son adresse e-mail. Les comptes soumis à validation restent en attente et les administrateurs en sont avertis.',
            ],
        ],
        'fields' => [
            'registration_open' => [
                'label' => 'Autoriser la création de nouveaux comptes',
                'helper' => 'Désactivée, la page d’inscription est fermée ; les membres existants peuvent toujours se connecter.',
            ],
            'restrict_email_domains' => [
                'label' => 'Réserver l’inscription à certains domaines',
                'helper' => 'Activée, seules les adresses se terminant par l’un des domaines autorisés ci-dessous sont acceptées.',
            ],
            'allowed_email_domains' => [
                'label' => 'Domaines autorisés',
                'helper' => 'Saisissez un domaine puis appuyez sur Entrée, par exemple univ-ghardaia.dz. Le domaine doit correspondre exactement à ce qui suit le @ : un sous-domaine s’ajoute séparément. Les domaines sont enregistrés en minuscules et ne s’appliquent que si l’option ci-dessus est activée.',
                'placeholder' => 'Ajouter un domaine',
            ],
            'teachers_require_approval' => [
                'label' => 'Valider les comptes des enseignants',
                'helper' => 'Le compte d’un nouvel enseignant reste en attente jusqu’à sa validation par un administrateur.',
            ],
            'staff_require_approval' => [
                'label' => 'Valider les comptes du personnel',
                'helper' => 'Le compte d’un nouveau membre du personnel reste en attente jusqu’à sa validation par un administrateur.',
            ],
        ],
        'validation' => [
            'domain' => '« :domain » n’est pas un nom de domaine valide. Saisissez le domaine seul, par exemple univ-ghardaia.dz.',
            'domains_required' => 'Ajoutez au moins un domaine, ou ne réservez plus l’inscription à certains domaines.',
        ],
    ],

    'features' => [
        'areas' => [
            'community' => [
                'heading' => 'Communauté et échanges',
                'description' => 'Espaces, discussions, messagerie et annonces.',
            ],
            'activities' => [
                'heading' => 'Activités et projets',
                'description' => 'Événements, initiatives de terrain, projets étudiants et parcours d’incubation.',
            ],
            'outreach' => [
                'heading' => 'Programme et communication',
                'description' => 'Conventions, partenaires et publications de la cellule médias et communication.',
            ],
            'recognition' => [
                'heading' => 'Talents et reconnaissance',
                'description' => 'Mettre en valeur les talents des membres et récompenser leur engagement.',
            ],
        ],
        'modules' => [
            'community' => [
                'label' => 'Ma communauté (MC)',
                'description' => 'Espaces de discussion, réflexions des enseignants, questions et sondages.',
            ],
            'messaging' => [
                'label' => 'Messagerie',
                'description' => 'Conversations individuelles et de groupe en temps réel.',
            ],
            'announcements' => [
                'label' => 'Annonces et orientation',
                'description' => 'Annonces ciblées avec accusé de lecture, et centre d’aide.',
            ],
            'web_push' => [
                'label' => 'Notifications du navigateur',
                'description' => 'Alertes instantanées dans le navigateur, surtout pour les annonces urgentes.',
            ],
            'events' => [
                'label' => 'Événements',
                'description' => 'Ateliers, campagnes et concours, avec inscription, billets QR et contrôle des présences.',
            ],
            'initiatives' => [
                'label' => 'Responsabilité sociale algérienne (ASR)',
                'description' => 'Initiatives de terrain, candidatures, heures de bénévolat vérifiées et indicateurs d’impact.',
            ],
            'projects' => [
                'label' => 'Projets d’avenir (SRFP)',
                'description' => 'Propositions de projets de responsabilité sociale, évaluation selon une grille de critères et vote.',
            ],
            'incubator' => [
                'label' => 'Mon investissement futur (MFI)',
                'description' => 'Parcours d’incubation personnel, de l’idée au lancement, avec Lean Canvas et journées de pitch.',
            ],
            'agreements' => [
                'label' => 'Conventions de coopération',
                'description' => 'Registre des conventions, engagements des parties et rappels de renouvellement.',
            ],
            'partners' => [
                'label' => 'Partenaires stratégiques',
                'description' => 'Annuaire des partenaires et bandeau de leurs logos sur la page d’accueil.',
            ],
            'news' => [
                'label' => 'Cellule médias et communication',
                'description' => 'Actualités, albums photo et kit presse.',
            ],
            'newsletter' => [
                'label' => 'Lettre d’information',
                'description' => 'Formulaire d’abonnement et lettre mensuelle.',
            ],
            'talents' => [
                'label' => 'Talents et potentiels',
                'description' => 'Profils et portfolios des talents, et annuaire public des talents.',
            ],
            'gamification' => [
                'label' => 'Points et badges',
                'description' => 'Points, badges, niveaux et classements.',
            ],
        ],
    ],

];
