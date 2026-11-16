<?php

/*
| Alumni (ADR-045): graduation actions of the users resource, refusal reasons, the alumni card of the student hub
| and the graduation notification. Platform mechanics only (contract §7.7): no numbers, dates or commitments.
*/

return [

    'actions' => [
        'graduate' => [
            'label' => 'Enregistrer le diplôme',
            'bulk_label' => 'Enregistrer le diplôme de la sélection',
            'modal_heading' => 'Enregistrer le diplôme de :name',
            'modal_description' => 'Le membre passe au statut d’alumni et garde son compte, son espace et son parcours académique (faculté, département, niveau et numéro d’étudiant). Vous pourrez annuler cette opération plus tard.',
            'bulk_modal_heading' => 'Enregistrer le diplôme des étudiants sélectionnés',
            'bulk_modal_description' => 'Chaque étudiant sélectionné passe au statut d’alumni avec la même année d’obtention et garde son compte, son espace et son parcours académique. Les comptes qui ne sont pas des étudiants, ou que vous ne gérez pas, sont ignorés.',
            'year_help' => 'L’année au cours de laquelle l’étudiant a terminé ses études.',
            'submit' => 'Enregistrer le diplôme',
            'success' => 'Diplôme enregistré.',
            'refused' => 'Diplôme non enregistré',
            'bulk_success' => 'Diplômes enregistrés : :count.',
            'bulk_partial' => 'Diplômes enregistrés : :graduated. Comptes ignorés : :skipped.',
            'bulk_none' => 'Aucun diplôme enregistré : aucun des comptes sélectionnés n’est un étudiant dont vous gérez le compte.',
            'bulk_skipped_help' => 'Seuls les étudiants non supprimés dont vous gérez le compte peuvent être diplômés ; les autres comptes n’ont pas été modifiés.',
        ],
        'revert' => [
            'label' => 'Annuler le diplôme',
            'modal_heading' => 'Annuler le diplôme de :name ?',
            'modal_description' => 'Le membre redevient étudiant et l’année d’obtention est effacée. Son parcours académique ne change pas et il n’est pas notifié.',
            'submit' => 'Annuler le diplôme',
            'success' => 'Diplôme annulé : le membre est de nouveau étudiant.',
            'refused' => 'Diplôme non annulé',
        ],
    ],

    'refused' => [
        'not_student' => 'Seuls les étudiants peuvent être diplômés.',
        'deleted' => 'Un compte supprimé ne peut pas être diplômé.',
        'year_out_of_range' => 'Choisissez une année d’obtention comprise entre :earliest et :latest.',
        'not_alumni' => 'Ce membre n’est pas alumni : il n’y a pas de diplôme à annuler.',
    ],

    'card' => [
        'heading' => 'Alumni depuis :year',
        'heading_without_year' => 'Statut d’alumni',
        'description' => 'Votre diplôme est enregistré. Vous gardez votre compte et votre espace comme avant.',
        'history' => [
            'heading' => 'Votre parcours est conservé',
            'description' => 'Vos informations académiques restent sur votre profil, comme trace de vos études.',
            'level' => 'Niveau à l’obtention du diplôme',
        ],
        'later' => [
            'heading' => 'Ce que les alumni pourront faire',
            'description' => 'Des fonctionnalités prévues pour les alumni, qui arriveront dans une version ultérieure de la plateforme.',
            'badge' => 'Dans une version ultérieure',
            'items' => [
                'mentoring' => [
                    'title' => 'Mentorat',
                    'description' => 'Partagez votre expérience en accompagnant des étudiants.',
                ],
                'opportunities' => [
                    'title' => 'Publication d’opportunités',
                    'description' => 'Publiez des offres de stage, de bénévolat et d’emploi pour les étudiants.',
                ],
                'spaces' => [
                    'title' => 'Espaces alumni',
                    'description' => 'Restez en contact avec votre promotion dans des espaces réservés aux alumni.',
                ],
            ],
        ],
        'profile_link' => 'Voir mon profil',
    ],

    'notifications' => [
        'greeting' => 'Bonjour :name,',
        'salutation' => 'L’équipe :app',
        'graduated' => [
            'subject' => 'Votre diplôme est enregistré — :app',
            'title' => 'Votre diplôme est enregistré',
            'body' => 'Votre compte affiche désormais le statut d’alumni, promotion :year. Votre parcours et votre espace restent les mêmes.',
            'line' => 'Votre diplôme a été enregistré sur la plateforme, promotion :year : votre compte affiche désormais le statut d’alumni.',
            'history' => 'Votre parcours académique (faculté, département, niveau et numéro d’étudiant) reste sur votre profil, et vous continuez à utiliser votre espace avec le même compte.',
            'later' => 'Des fonctionnalités pour les alumni, comme le mentorat, la publication d’opportunités et les espaces alumni, arriveront dans une version ultérieure de la plateforme.',
            'action' => 'Ouvrir mon espace',
            'outro' => 'S’il s’agit d’une erreur, contactez les administrateurs de votre établissement.',
        ],
    ],

];
