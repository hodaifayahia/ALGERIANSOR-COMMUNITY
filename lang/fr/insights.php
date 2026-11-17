<?php

/*
 * Admin dashboard insights and the Reports page (Phase 9 contract §6.2, §8.1-8.2, §11). Owner: p9-insights.
 */
return [
    'kpis' => [
        'heading' => 'Indicateurs d’activité',
        'description' => 'Chiffres de l’établissement affiché sur les derniers mois.',
        'members' => 'Membres actifs',
        'posts_30d' => 'Publications des 30 derniers jours',
        'events_held_30d' => 'Événements tenus en 30 jours',
        'attendance_30d' => 'Présences enregistrées en 30 jours',
        'volunteer_hours' => 'Heures de bénévolat validées',
        'projects_active' => 'Projets en cours',
        'certificates' => 'Certificats délivrés',
    ],
    'trends' => [
        'heading' => 'Évolution de l’activité',
        'description' => 'Tendances mensuelles sur les douze derniers mois.',
        'posts' => 'Publications',
        'check_ins' => 'Présences',
        'volunteer_hours' => 'Heures de bénévolat validées',
        'new_members' => 'Nouveaux membres',
        'month' => 'Mois',
    ],
    'reports' => [
        'description' => 'Exportez les données de l’établissement affiché en CSV ou Excel ; les fichiers arrivent dans vos notifications dès qu’ils sont prêts.',
        'none' => 'Aucun export ne vous est accessible pour le moment.',
        'members' => [
            'title' => 'Membres',
            'description' => 'Liste des membres, statut de leur compte et rattachement académique.',
        ],
        'attendance' => [
            'title' => 'Présence aux événements',
            'description' => 'Inscriptions aux événements et heures d’enregistrement de la présence.',
        ],
        'volunteer_hours' => [
            'title' => 'Heures de bénévolat',
            'description' => 'Heures déclarées par initiative et leur statut de validation.',
        ],
        'projects' => [
            'title' => 'Projets',
            'description' => 'Projets des étudiants, leur statut et leurs équipes.',
        ],
        'certificates' => [
            'title' => 'Certificats',
            'description' => 'Certificats délivrés, codes de vérification et révocations.',
        ],
        'records' => [
            'attendance' => 'inscriptions',
            'volunteer_hours' => 'heures de bénévolat',
            'projects' => 'projets',
            'certificates' => 'certificats',
        ],
    ],
];
