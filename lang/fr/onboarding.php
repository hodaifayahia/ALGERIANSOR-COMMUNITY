<?php

return [

    'title' => 'Configurer votre compte',

    'welcome' => [
        'heading' => 'Bienvenue sur la plateforme',
        'description' => 'Quatre étapes rapides pour adapter la plateforme à vous : votre photo, les causes qui vous tiennent à cœur, un aperçu des espaces à venir, puis votre première action.',
        'greeting' => 'Bonjour :name !',
        'duration' => 'Comptez environ deux minutes ; tout reste modifiable ensuite.',
    ],

    'wizard_label' => 'Étapes de configuration du compte',

    'steps' => [
        'photo' => [
            'label' => 'Votre photo',
            'description' => 'Facultatif',
            'heading' => 'Ajoutez une photo de profil',
            'text' => 'Une photo aide vos enseignants et vos camarades à vous reconnaître dans les espaces et les initiatives. Cette étape est facultative : vous pourrez ajouter une photo plus tard depuis votre profil.',
            'privacy_note' => 'Avant d’être affichée, la photo est recompressée et débarrassée de ses métadonnées (comme la position géographique). Elle n’est visible que selon les réglages de visibilité de votre profil.',
        ],
        'interests' => [
            'label' => 'Vos centres d’intérêt',
            'description' => 'De 1 à :max',
            'heading' => 'Quelles causes vous tiennent à cœur ?',
            'text' => 'Choisissez au moins une cause et jusqu’à :max. Elles nous serviront à vous suggérer des espaces, des initiatives et des événements adaptés.',
        ],
        'spaces' => [
            'label' => 'Les espaces',
            'description' => 'Un aperçu de la suite',
            'badge' => 'Bientôt',
            'heading' => 'Les espaces arrivent bientôt',
            'text' => 'Les espaces sont de petites communautés où étudiants et enseignants se retrouvent autour d’une cause ou d’un projet : réflexions des enseignants, discussions, questions-réponses et actions de terrain. Ils ouvriront lors de la prochaine étape de la plateforme ; nous vous en suggérerons alors trois.',
            'suggestions' => [
                'heading' => 'Nos suggestions partiront de vos centres d’intérêt',
                'text' => 'À l’ouverture des espaces, nous choisirons pour vous trois espaces liés aux causes ci-dessous et nous vous préviendrons.',
                'interests_label' => 'Les causes que vous avez choisies',
                'no_interests' => 'Vous n’avez encore choisi aucune cause. Revenez à l’étape précédente pour indiquer ce qui vous intéresse.',
                'slot' => 'Espace suggéré n° :number — disponible à l’ouverture des espaces',
            ],
            'teacher' => [
                'heading' => 'En tant qu’enseignant, vous créerez votre propre espace',
                'text' => 'Vous pourrez créer un espace pour vos étudiants, y publier vos réflexions, lancer des sondages et des questions, et accompagner les initiatives que vous encadrez.',
            ],
            'student' => [
                'discuss' => 'Échangez vos idées avec vos camarades et vos enseignants.',
                'learn' => 'Lisez les réflexions des enseignants et posez vos questions.',
                'act' => 'Rejoignez des actions de terrain et prouvez votre impact.',
            ],
        ],
        'first_action' => [
            'label' => 'Votre première action',
            'description' => 'Commencez ici',
            'heading' => 'Par quoi voulez-vous commencer ?',
            'text' => 'Choisissez votre première action : nous enregistrons votre configuration, puis nous vous y emmenons directement.',
            'finish_hint' => 'Ou cliquez sur « Terminer la configuration » pour rejoindre votre page d’accueil.',
        ],
    ],

    'first_actions' => [
        'profile' => [
            'student' => [
                'title' => 'Complétez votre profil',
                'description' => 'Ajoutez une courte présentation et vos compétences pour que les enseignants puissent vous inviter aux initiatives qui vous correspondent.',
            ],
            'teacher' => [
                'title' => 'Complétez votre profil académique',
                'description' => 'Vérifiez votre faculté et votre département, et présentez en quelques mots vos domaines d’enseignement et de recherche.',
            ],
            'cta' => 'Aller à mon profil',
        ],
        'security' => [
            'title' => 'Sécurisez votre compte',
            'description' => 'Activez la vérification en deux étapes pour protéger votre compte même si quelqu’un connaît votre mot de passe. Facultatif, mais recommandé.',
            'cta' => 'Activer la vérification en deux étapes',
        ],
        'programme' => [
            'title' => 'Découvrez le programme',
            'student' => [
                'description' => 'Découvrez ce que le programme Responsabilité sociale algérienne vous offre : apprendre, agir sur le terrain et faire reconnaître votre engagement.',
            ],
            'teacher' => [
                'description' => 'Découvrez le programme Responsabilité sociale algérienne et la façon d’accompagner vos étudiants de l’idée à l’impact.',
            ],
            'cta' => 'Découvrir le programme',
        ],
        'done' => 'Fait',
    ],

    'actions' => [
        'next' => 'Suivant',
        'previous' => 'Précédent',
        'finish' => 'Terminer la configuration',
        'skip' => [
            'label' => 'Passer pour l’instant',
            'modal' => [
                'heading' => 'Passer la configuration ?',
                'description' => 'Vos choix dans ces étapes ne seront pas enregistrés et cet assistant ne vous sera plus proposé. Vous pourrez ajouter votre photo et vos centres d’intérêt à tout moment depuis votre profil.',
                'confirm' => 'Oui, passer',
                'cancel' => 'Continuer la configuration',
            ],
        ],
    ],

    'notifications' => [
        'finished' => [
            'title' => 'Votre compte est prêt',
            'body' => 'Bienvenue dans la communauté de la responsabilité sociale ! Vos prochaines étapes vous attendent sur votre page d’accueil.',
        ],
        'skipped' => [
            'title' => 'Configuration passée',
            'body' => 'Vous pourrez compléter votre profil et choisir vos centres d’intérêt à tout moment depuis la page Profil.',
        ],
    ],

    'validation' => [
        'causes_required' => 'Choisissez au moins une cause pour continuer.',
    ],

];
