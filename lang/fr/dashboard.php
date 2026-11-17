<?php

return [

    'greeting' => [
        'morning' => 'Bonjour :name',
        'afternoon' => 'Bon après-midi :name',
        'evening' => 'Bonsoir :name',
    ],

    /*
    | Seed → Palm → Oasis: levels and points arrive with the recognition programme (Phase 9).
    */
    'level' => [
        'chip' => 'Votre niveau : :level',
        'heading' => 'Votre parcours dans le programme',
        'description' => 'Votre parcours commence au niveau « Graine », puis grandit jusqu’au « Palmier » et à l’« Oasis » à mesure que vous agissez. Les points et les badges arriveront bientôt avec le programme de reconnaissance.',
        'journey_label' => 'Niveaux du parcours',
        'current' => 'votre niveau actuel',
        'locked' => 'débloqué plus tard',
        'levels' => [
            'seed' => 'Graine',
            'palm' => 'Palmier',
            'oasis' => 'Oasis',
        ],
    ],

    'completion' => [
        'heading' => 'Complétude de votre profil',
        'description' => 'Un profil complet nous aide à vous faire des suggestions adaptées et permet aux enseignants de vous inviter plus facilement aux initiatives.',
        'teacher_description' => 'Un profil complet aide les étudiants à vous connaître et leur facilite l’accès à vos espaces.',
        'short' => 'Profil complété',
        'count' => 'Étapes terminées : :done sur :total',
        'ring_label' => 'Taux de complétude du profil',
        'ring_caption' => 'complété',
    ],

    'checklist' => [
        'status' => [
            'done' => 'fait',
            'pending' => 'à faire',
            'optional' => 'Facultatif',
        ],
        'items' => [
            'photo' => [
                'label' => 'Ajoutez une photo de profil',
                'description' => 'Pour que vos camarades et vos enseignants vous reconnaissent.',
                'action' => 'Ajouter une photo',
            ],
            'interests' => [
                'label' => 'Choisissez vos centres d’intérêt',
                'description' => 'Au moins une cause, pour des suggestions adaptées.',
                'action' => 'Choisir des causes',
            ],
            'about' => [
                'label' => 'Présentez-vous',
                'description' => 'Une courte présentation et au moins une compétence.',
                'action' => 'Rédiger une présentation',
            ],
            'academic' => [
                'label' => 'Complétez vos informations académiques',
                'description' => 'Votre faculté et votre département.',
                'action' => 'Compléter',
            ],
            'two_factor' => [
                'label' => 'Activez la vérification en deux étapes',
                'description' => 'Une protection supplémentaire pour votre compte.',
                'action' => 'Activer',
            ],
        ],
    ],

    'interests' => [
        'heading' => 'Vos centres d’intérêt',
        'description' => 'Les causes que vous avez choisies : nos suggestions partent d’elles.',
        'edit' => 'Modifier mes centres d’intérêt',
        'empty' => [
            'heading' => 'Aucune cause choisie pour l’instant',
            'description' => 'Choisissez les causes qui vous tiennent à cœur pour recevoir des suggestions qui vous ressemblent.',
        ],
    ],

    'next' => [
        'heading' => 'Vos prochaines étapes',
        'description' => 'Ce que vous pouvez faire dès maintenant sur la plateforme.',
        'items' => [
            'profile' => [
                'title' => 'Complétez votre profil',
                'description' => 'Une photo, une présentation et des compétences : trois étapes pour un profil plus parlant.',
                'cta' => 'Compléter mon profil',
            ],
            'profile_teacher' => [
                'title' => 'Complétez votre profil académique',
                'description' => 'Vérifiez votre faculté et votre département, et présentez vos domaines d’intérêt à vos étudiants.',
                'cta' => 'Compléter mon profil',
            ],
            'security' => [
                'title' => 'Sécurisez votre compte',
                'description' => 'Activez la vérification en deux étapes pour protéger votre compte même si votre mot de passe venait à fuiter.',
                'cta' => 'Activer la vérification en deux étapes',
            ],
            'privacy' => [
                'title' => 'Vos données, vos choix',
                'description' => 'Téléchargez une copie de vos données ou choisissez qui voit votre profil.',
                'cta' => 'Gérer ma confidentialité',
            ],
            'programme' => [
                'title' => 'Découvrez le programme',
                'description' => 'Apprendre, vivre, prouver : ce que le programme vous apporte.',
                'cta' => 'En savoir plus',
            ],
        ],
    ],

    'teasers' => [
        'badge' => 'Bientôt',
        'student' => [
            'heading' => 'Bientôt sur la plateforme',
            'description' => 'Ces rubriques sont en préparation et apparaîtront ici dès leur ouverture.',
            'items' => [
                'spaces' => [
                    'title' => 'Espaces et clubs',
                    'description' => 'Rejoignez des communautés autour de vos centres d’intérêt et participez aux discussions et aux réflexions des enseignants.',
                    'cta' => 'Parcourir les espaces',
                ],
                'events' => [
                    'title' => 'Événements',
                    'description' => 'Ateliers, campagnes et rencontres de terrain, avec inscription et billet d’entrée.',
                ],
                'initiatives' => [
                    'title' => 'Initiatives et bénévolat',
                    'description' => 'Participez à des actions de terrain et enregistrez vos heures de bénévolat vérifiées.',
                ],
                'projects' => [
                    'title' => 'Projets',
                    'description' => 'Proposez un projet de responsabilité sociale, seul ou en équipe.',
                ],
            ],
        ],
        'teacher' => [
            'heading' => 'Vos futurs outils d’enseignant',
            'description' => 'Nous préparons des outils pour vous aider à accompagner vos étudiants ; ils apparaîtront ici au fur et à mesure.',
            'items' => [
                'spaces' => [
                    'title' => 'Mes espaces',
                    'description' => 'Créez un espace pour vos étudiants et animez-le à votre façon.',
                    'cta' => 'Gérer mes espaces',
                ],
                'reflections' => [
                    'title' => 'Réflexions',
                    'description' => 'Publiez vos réflexions et partagez votre expérience avec vos étudiants.',
                    'cta' => 'Voir les réflexions',
                ],
                'announcements' => [
                    'title' => 'Annonces',
                    'description' => 'Adressez des annonces à vos espaces, à votre faculté ou à un niveau d’études, et voyez qui les a lues.',
                ],
                'events' => [
                    'title' => 'Événements et présence',
                    'description' => 'Organisez vos événements et enregistrez les présences en scannant un code QR.',
                ],
                'hours' => [
                    'title' => 'Validation des heures de bénévolat',
                    'description' => 'Vérifiez et validez les heures déclarées par vos étudiants.',
                ],
                'reviews' => [
                    'title' => 'Évaluation des projets',
                    'description' => 'Évaluez les projets des étudiants selon une grille claire et guidez-les.',
                ],
            ],
        ],
    ],

    'programme' => [
        'description' => 'Un programme porté par l’Université de Ghardaïa en partenariat avec ALGERIANSOR COMMUNITY pour faire de la responsabilité sociale une pratique quotidienne des étudiants, des enseignants et du personnel.',
        'pillars' => [
            'learn' => [
                'title' => 'Apprendre',
                'description' => 'Comprendre la responsabilité sociale grâce aux réflexions, aux ateliers et aux contenus de sensibilisation.',
            ],
            'act' => [
                'title' => 'Agir',
                'description' => 'S’engager dans des initiatives et des événements de terrain, à Ghardaïa et au-delà.',
            ],
            'prove' => [
                'title' => 'Prouver',
                'description' => 'Obtenir des heures de bénévolat vérifiées, des certificats et des badges qui attestent de votre impact.',
            ],
        ],
    ],

    'teacher' => [
        'placement' => [
            'heading' => 'Votre faculté et votre département',
            'description' => 'Votre rattachement académique, tel que vos étudiants le voient.',
            'missing_department' => 'Département non renseigné',
            'member_since' => 'Membre depuis',
            'edit' => 'Modifier mes informations académiques',
            'empty' => [
                'heading' => 'Faculté non renseignée',
                'description' => 'Indiquez votre faculté et votre département pour que vos étudiants vous identifient.',
            ],
        ],
    ],

];
