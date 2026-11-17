<?php

return [
    'empty' => 'Aucune initiative de volontariat n’est ouverte pour le moment.',
    'deleted_member' => 'Membre supprimé',

    'tabs' => [
        'label' => 'Sections de la page Volontariat',
        'open' => 'Initiatives ouvertes',
        'mine' => 'Mes initiatives',
        'hours' => 'Mes heures',
    ],

    'stats' => [
        'approved' => 'Heures validées',
        'pending' => 'Heures en attente de validation',
        'hours_unit' => 'heures de volontariat',
        'hours_value' => 'Heures : :hours',
    ],

    'widget' => [
        'heading' => 'Heures de volontariat',
    ],

    'card' => [
        'joined' => 'Vous y participez',
        'dates' => 'Période',
        'unlimited' => 'Nombre de volontaires illimité',
        'slots_left' => 'Places restantes : :count',
    ],

    'empty_open' => [
        'heading' => 'Aucune initiative ouverte pour le moment',
        'description' => 'Les initiatives de volontariat ouvertes aux inscriptions dans votre établissement apparaîtront ici.',
    ],
    'empty_mine' => [
        'heading' => 'Vous ne participez encore à aucune initiative',
        'description' => 'Parcourez les initiatives ouvertes et inscrivez-vous à celles qui vous conviennent.',
    ],
    'empty_hours' => [
        'heading' => 'Vous n’avez encore déclaré aucune heure',
        'description' => 'Déclarez vos heures depuis la page de l’initiative où vous êtes volontaire, pour validation par le responsable.',
    ],
    'empty_sessions' => 'Aucune séance n’est encore prévue pour cette initiative.',

    'hours' => [
        'line' => 'Heures : :hours · :date',
        'session' => 'Séance : :title',
        'note' => 'Remarque du responsable : :note',
        'initiative_gone' => 'Initiative supprimée',
    ],

    'sections' => [
        'about' => 'À propos de l’initiative',
        'sessions' => 'Séances de volontariat',
        'my_hours' => 'Mes heures sur cette initiative',
        'practical' => 'Informations pratiques',
    ],

    'actions' => [
        'sign_up' => 'Devenir volontaire',
        'sign_up_description' => 'Le responsable sera informé de votre inscription ; vous pourrez vous retirer à tout moment.',
        'withdraw' => 'Se retirer de l’initiative',
        'withdraw_description' => 'Vos heures déclarées restent enregistrées, mais vous ne pourrez plus en déclarer de nouvelles.',
        'manage' => 'Gérer l’initiative',
        'log_hours' => 'Déclarer des heures',
        'delete_hour' => 'Supprimer ces heures',
        'delete_hour_description' => 'Ces heures n’ont pas encore été validées ; la déclaration sera définitivement supprimée.',
    ],

    'fields' => [
        'hours_help' => 'Maximum par déclaration : :max heures.',
        'no_session' => 'Sans séance précise',
        'description_help' => 'Décrivez brièvement ce que vous avez fait.',
    ],

    'toasts' => [
        'signed_up' => 'Vous avez rejoint l’initiative, merci !',
        'withdrew' => 'Vous vous êtes retiré de l’initiative.',
        'hours_logged' => 'Vos heures ont été envoyées au responsable pour validation.',
        'hour_deleted' => 'Déclaration supprimée.',
    ],

    'errors' => [
        'not_allowed' => 'Vous ne pouvez pas effectuer cette action.',
        'full' => 'Le nombre de volontaires de cette initiative est atteint.',
        'removed' => 'Le responsable vous a retiré de cette initiative ; vous ne pouvez plus vous y inscrire.',
        'not_volunteer' => 'Vous n’êtes pas volontaire actif de cette initiative.',
        'not_pending' => 'Ces heures ont déjà été examinées et ne peuvent plus être modifiées.',
        'note_required' => 'Indiquez le motif du refus pour le volontaire.',
        'title' => 'Le titre est obligatoire et ne dépasse pas 160 caractères.',
        'dates_order' => 'La date de fin ne peut pas précéder la date de début.',
        'slots' => 'Le nombre de volontaires demandé doit être d’au moins un.',
        'supervisor' => 'Le responsable doit être un enseignant actif de l’établissement.',
        'session_order' => 'La fin de la séance doit suivre son début.',
        'session_outside' => 'La séance doit se situer dans la période de l’initiative.',
        'date' => 'La date du travail est obligatoire.',
        'future' => 'Impossible de déclarer des heures à une date future.',
        'outside_dates' => 'La date du travail doit se situer dans la période de l’initiative.',
        'hours_cap' => 'Le nombre d’heures doit être supérieur à zéro et ne pas dépasser :max par déclaration.',
        'description' => 'La description est obligatoire et ne dépasse pas :max caractères.',
        'session_mismatch' => 'La séance choisie n’appartient pas à cette initiative.',
    ],

    'resource' => [
        'sections' => [
            'details' => 'Détails de l’initiative',
            'schedule' => 'Période et inscriptions',
        ],
        'supervisor_help' => 'Enseignant de l’établissement qui valide les heures des volontaires. Laissez vide pour que l’administration s’en charge.',
        'slots_help' => 'Laissez vide si le nombre de volontaires n’est pas limité.',
        'columns' => [
            'volunteers' => 'Volontaires',
            'pending_hours' => 'Heures en attente',
        ],
        'empty' => 'Aucune initiative de volontariat pour le moment.',
        'sessions' => [
            'add' => 'Ajouter une séance',
            'added' => 'Séance ajoutée.',
            'remove' => 'Supprimer la séance',
            'remove_description' => 'Les heures déclarées sur cette séance restent, sans lien avec elle.',
            'removed' => 'Séance supprimée.',
            'empty' => 'Aucune séance pour le moment.',
        ],
        'volunteers' => [
            'remove' => 'Retirer le volontaire',
            'remove_description' => 'Ce volontaire ne pourra plus s’inscrire à l’initiative ; ses heures validées restent enregistrées.',
            'removed' => 'Volontaire retiré.',
            'empty' => 'Aucun volontaire inscrit pour le moment.',
        ],
        'hours' => [
            'approve' => 'Valider',
            'approved' => 'Heures validées.',
            'reject' => 'Refuser les heures',
            'rejected' => 'Heures refusées.',
            'approve_selected' => 'Valider les heures sélectionnées',
            'approved_many' => 'Déclarations validées : :count',
            'empty' => 'Aucune heure déclarée pour le moment.',
        ],
    ],

    'notifications' => [
        'open' => 'Voir l’initiative',
        'signed_up' => [
            'title' => 'Nouveau volontaire : :name',
            'body' => 'A rejoint l’initiative « :initiative ».',
        ],
        'hours_submitted' => [
            'title' => 'Heures de volontariat à valider de :name',
            'body' => 'Heures : :hours sur l’initiative « :initiative ».',
        ],
        'hours_approved' => [
            'title' => 'Vos heures de volontariat sont validées',
            'body' => 'Heures validées : :hours sur l’initiative « :initiative ».',
        ],
        'hours_rejected' => [
            'title' => 'Vos heures de volontariat n’ont pas été validées',
            'body' => 'Heures : :hours sur l’initiative « :initiative ». Remarque du responsable : :note',
        ],
    ],

];
