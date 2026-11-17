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
        'company_profile' => 'Profil de l’entreprise',
        'public_site' => 'Site public',
        'features' => 'Modules',
        'community' => 'Communauté',
        'messaging' => 'Messagerie',
        'projects' => 'Projets et incubation',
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
        'registration' => [
            'navigation' => 'Inscriptions',
            'title' => 'Paramètres d’inscription',
            'subheading' => 'Ouvrir ou fermer les inscriptions sur toute la plateforme. Les règles d’inscription se règlent dans chaque établissement.',
        ],
        'features' => [
            'navigation' => 'Modules',
            'title' => 'Activation des modules',
            'subheading' => 'Activez ou désactivez les modules de la plateforme. Un module désactivé disparaît des menus et des pages pour tout le monde ; ses données sont conservées.',
        ],
        'community' => [
            'navigation' => 'Communauté',
            'title' => 'Paramètres de la communauté',
            'subheading' => 'Les listes d’expressions interdites dans les publications et les commentaires, et le nombre de signalements qui masque automatiquement un contenu en attendant sa vérification. S’applique à tous les établissements.',
        ],
        'messaging' => [
            'navigation' => 'Messagerie',
            'title' => 'Paramètres de la messagerie',
            'subheading' => 'La taille maximale des pièces jointes et la possibilité pour les étudiants d’écrire à leurs camarades. S’applique à tous les établissements.',
        ],
        'projects' => [
            'navigation' => 'Projets',
            'title' => 'Paramètres des projets',
            'subheading' => 'La taille des équipes, les pondérations des critères d’évaluation, le vote sur les projets et la taille maximale des pièces jointes. S’applique à tous les établissements.',
        ],
    ],

    'projects' => [
        'sections' => [
            'rubric' => 'Pondérations des critères d’évaluation',
        ],
        'fields' => [
            'max_team_size' => [
                'label' => 'Nombre maximal de membres par équipe',
                'helper' => 'De 2 à 10 membres, chef d’équipe compris.',
            ],
            'rubric_weights' => [
                'label' => 'Pondérations des critères',
                'helper' => 'Poids de chaque critère, de 0 à 100. Un poids de 0 signifie que le critère n’est pas évalué.',
            ],
            'voting_enabled' => [
                'label' => 'Activer le vote sur les projets',
                'helper' => 'Le comité ouvre une période de vote sur les projets acceptés.',
            ],
            'attachment_max_kb' => [
                'label' => 'Taille maximale d’une pièce jointe (Ko)',
                'helper' => 'De 512 à 20480 Ko par fichier.',
            ],
        ],
    ],

    'messaging' => [
        'fields' => [
            'attachment_max_kb' => [
                'label' => 'Taille maximale d’une pièce jointe (Ko)',
                'helper' => 'De 512 à 20480 Ko par fichier.',
            ],
            'students_can_message_students' => [
                'label' => 'Autoriser les étudiants à écrire à leurs camarades',
                'helper' => 'Uniquement à un camarade qui partage un espace, un événement ou une initiative.',
            ],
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
        'fields' => [
            'hero_title' => 'Titre principal',
            'hero_subtitle' => 'Accroche',
            'hero_primary_cta' => 'Libellé du bouton principal',
            'hero_secondary_cta' => 'Libellé du bouton secondaire',
            'show_values_block' => 'Section des valeurs (verset et hadith)',
            'show_live_counters' => 'Compteurs en direct',
        ],
    ],

    'registration' => [
        'sections' => [
            'access' => [
                'heading' => 'Ouverture des inscriptions',
                'description' => 'Décidez si la plateforme accepte de nouvelles demandes d’inscription.',
            ],
            'institutions' => [
                'heading' => 'Règles d’inscription de chaque établissement',
                'description' => 'Chaque établissement a ses propres règles : inscriptions ouvertes ou fermées, réservées aux domaines de ses adresses e-mail, validation des comptes des enseignants et du personnel. Elles se règlent sur la fiche de chaque établissement ; l’interrupteur ci-dessus ferme les inscriptions de toute la plateforme, quelles que soient ces règles.',
            ],
        ],
        'fields' => [
            'registration_open' => [
                'label' => 'Autoriser la création de nouveaux comptes',
                'helper' => 'Désactivée, la page d’inscription est fermée dans tous les établissements ; les membres existants peuvent toujours se connecter.',
            ],
            /*
            | Former platform-wide rules, now set per institution: kept to label the older entries of the activity log.
            */
            'restrict_email_domains' => [
                'label' => 'Réserver l’inscription à certains domaines',
            ],
            'allowed_email_domains' => [
                'label' => 'Domaines autorisés',
            ],
            'teachers_require_approval' => [
                'label' => 'Valider les comptes des enseignants',
            ],
            'staff_require_approval' => [
                'label' => 'Valider les comptes du personnel',
            ],
        ],
        'actions' => [
            'manage_institutions' => 'Régler les règles des établissements',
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
                'description' => 'Registre des conventions, engagements des parties et exemplaires signés, consultables par les partenaires concernés.',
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
