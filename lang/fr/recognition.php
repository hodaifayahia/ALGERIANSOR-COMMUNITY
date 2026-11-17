<?php

/*
| Recognition: points, badges, leaderboard (Phase 8, owner p8-recognition).
*/

return [

    'placeholder' => [
        'heading' => 'Réalisations en préparation',
        'description' => 'Cette page sera bientôt disponible.',
    ],

    'sources' => [
        'event_attended' => 'Présence à l’événement : :subject',
        'volunteer_hours' => 'Heures de bénévolat validées : :subject',
        'project_accepted' => 'Projet accepté : :subject',
        'best_answer' => 'Meilleure réponse',
        'manual' => 'Ajustement manuel : :reason',
    ],

    'reason' => 'Motif',

    'points_value' => 'Points : :count',

    'widget' => [
        'heading' => 'Mes réalisations',
        'points' => 'Mes points',
        'points_month' => 'Ce mois-ci : :count',
        'rank' => 'Mon rang dans l’établissement',
        'rank_value' => 'Rang :rank',
        'not_ranked' => 'Pas encore classé',
        'badges' => 'Mes badges',
        'badges_none' => 'Aucun badge pour l’instant',
    ],

    'achievements' => [
        'points_all' => 'Total des points',
        'points_month' => 'Points de ce mois',
        'rank' => 'Rang dans l’établissement',
        'not_ranked' => 'Gagnez vos premiers points pour apparaître au classement.',
        'earned_heading' => 'Mes badges',
        'earned_empty' => 'Aucun badge pour l’instant. Participez aux événements et aux initiatives pour obtenir vos premiers badges.',
        'awarded_on' => 'Obtenu le :date',
        'locked_heading' => 'Badges à obtenir',
        'locked_empty' => 'Vous avez obtenu tous les badges disponibles. Bravo !',
        'progress' => 'Progression : :value sur :threshold',
        'ledger_heading' => 'Derniers points',
        'ledger_empty' => 'Aucun point pour l’instant.',
    ],

    'leaderboard' => [
        'description' => 'Classement des étudiants de l’établissement selon leurs points.',
        'anonymous' => 'Membre',
        'you' => 'Vous',
        'rank' => 'Rang',
        'member' => 'Membre',
        'points' => 'Points',
        'institution' => 'Établissement',
        'empty' => 'Pas encore de classement pour cette période.',
        'your_rank' => 'Votre rang : :rank',
        'not_ranked' => 'Vous n’êtes pas encore classé pour cette période.',
    ],

    'badges' => [
        'sections' => [
            'details' => 'Badge',
            'texts' => 'Nom et description',
            'rule' => 'Règle d’attribution',
        ],
        'rule_help' => 'Le badge est attribué automatiquement lorsque le seuil est atteint. Laissez la mesure et le seuil vides pour un badge attribué manuellement.',
        'key_help' => 'Identifiant fixe en lettres latines minuscules, chiffres et tiret bas.',
        'manual_only' => 'Manuel',
        'holders' => 'Titulaires',
        'holders_count' => 'Titulaires',
        'holders_empty' => 'Personne ne détient encore ce badge.',
        'automatic' => 'Automatique',
        'colors' => [
            'primary' => 'Principale',
            'success' => 'Vert',
            'warning' => 'Orange',
            'danger' => 'Rouge',
            'info' => 'Bleu',
            'gray' => 'Gris',
        ],
        'actions' => [
            'award' => 'Attribuer le badge',
            'revoke' => 'Retirer le badge',
            'revoke_description' => 'Le badge sera retiré à ce membre et l’opération sera inscrite au journal d’activité.',
        ],
        'toasts' => [
            'awarded' => 'Badge attribué.',
            'revoked' => 'Badge retiré.',
        ],
    ],

    'points' => [
        'adjust' => 'Ajuster les points',
        'points_help' => 'Nombre positif pour ajouter, négatif pour retirer.',
        'adjusted' => 'Ajustement enregistré.',
        'empty' => 'Aucune écriture de points pour l’instant.',
    ],

    'notifications' => [
        'open' => 'Voir mes réalisations',
        'badge_earned' => [
            'title' => 'Nouveau badge obtenu',
            'body' => 'Félicitations ! Vous avez obtenu le badge « :badge ».',
        ],
    ],

    'errors' => [
        'module_off' => 'Le système de points et de badges est désactivé.',
        'reason_required' => 'Le motif est obligatoire.',
        'zero_points' => 'Le nombre de points doit être différent de zéro.',
        'already_awarded' => 'Ce membre détient déjà ce badge.',
        'not_awarded' => 'Ce membre ne détient pas ce badge.',
        'other_institution' => 'Ce membre appartient à un autre établissement.',
        'invalid_member' => 'Choisissez un membre dans la liste.',
    ],

];
