<?php

return [
    'empty' => 'Aucun événement à venir pour le moment.',

    'formats' => [
        'datetime' => 'l j F Y, H:i',
        'short' => 'j F, H:i',
    ],

    'common' => [
        'deleted_member' => 'Membre supprimé',
    ],

    'page' => [
        'tabs_label' => 'Filtrer les événements',
        'tabs' => [
            'upcoming' => 'Événements à venir',
            'mine' => 'Mes événements',
            'past' => 'Événements passés',
        ],
        'empty' => [
            'upcoming' => 'Aucun événement à venir pour le moment.',
            'mine' => 'Vous n’êtes inscrit à aucun événement à venir.',
            'past' => 'Aucun événement passé auquel vous avez participé.',
        ],
        'empty_help' => 'Revenez sur cette page : les nouveaux événements y sont publiés dès leur annonce.',
        'organiser_badge' => 'J’organise',
        'no_capacity' => 'Places illimitées',
        'seats_left' => 'Places restantes : :count',
    ],

    'view' => [
        'cancelled_banner' => 'Cet événement a été annulé.',
        'draft_banner' => 'Cet événement est un brouillon non publié, invisible pour les membres.',
        'details' => 'Détails de l’événement',
        'when' => 'Date',
        'registration' => 'Inscription',
        'waitlist_position' => 'Votre rang sur la liste d’attente : :position',
        'registration_closed' => 'Les inscriptions à cet événement sont closes.',
        'ticket' => 'Votre billet',
        'ticket_qr' => 'QR code de votre billet',
        'checked_in' => 'Présence enregistrée',
        'organiser' => 'Suivi et présences',
        'counts' => [
            'registered' => 'Inscrits',
            'waitlisted' => 'Liste d’attente',
            'checked_in' => 'Présents',
        ],
    ],

    'actions' => [
        'register' => 'M’inscrire',
        'join_waitlist' => 'Rejoindre la liste d’attente',
        'cancel_registration' => 'Annuler mon inscription',
        'cancel_registration_confirm' => 'Votre place sera proposée à quelqu’un d’autre. Annuler votre inscription ?',
        'publish' => 'Publier l’événement',
        'publish_confirm' => 'L’événement sera visible par les membres de l’établissement et les inscriptions seront ouvertes. Le publier ?',
        'cancel_event' => 'Annuler l’événement',
        'cancel_event_confirm' => 'Tous les inscrits seront prévenus et l’annulation est définitive. Annuler l’événement ?',
        'check_in_page' => 'Enregistrer les présences',
        'check_in' => 'Enregistrer sa présence',
        'undo_check_in' => 'Annuler la présence',
        'remove_registration' => 'Annuler l’inscription',
        'remove_registration_confirm' => 'L’inscription de ce membre sera annulée et sa place proposée à la liste d’attente. Continuer ?',
        'export' => 'Exporter la liste de présence',
        'edit' => 'Modifier l’événement',
    ],

    'toasts' => [
        'registered' => 'Vous êtes inscrit à l’événement.',
        'waitlisted' => 'Vous êtes sur la liste d’attente ; nous vous préviendrons si une place se libère.',
        'registration_cancelled' => 'Votre inscription a été annulée.',
        'published' => 'L’événement a été publié.',
        'cancelled' => 'L’événement a été annulé et les inscrits prévenus.',
        'checked_in' => 'Présence enregistrée.',
        'check_in_undone' => 'La présence a été annulée.',
        'registration_removed' => 'L’inscription du membre a été annulée.',
    ],

    'errors' => [
        'not_allowed' => 'Vous n’êtes pas autorisé à effectuer cette action.',
        'rate_limited' => 'Trop de tentatives en peu de temps. Réessayez dans :seconds secondes.',
        'institution_required' => 'Choisissez l’établissement.',
        'title_invalid' => 'Saisissez un titre qui ne dépasse pas la longueur autorisée.',
        'starts_required' => 'Indiquez la date de début.',
        'ends_after_starts' => 'La date de fin doit être postérieure à la date de début.',
        'deadline_before_start' => 'La date limite d’inscription ne peut pas dépasser la date de début.',
        'location_required' => 'Indiquez le lieu de l’événement.',
        'link_required' => 'Saisissez un lien de participation valide commençant par https://.',
        'cancelled' => 'Cet événement a été annulé.',
        'not_draft' => 'Cet événement est déjà publié ou annulé.',
        'already_started' => 'Cet événement a commencé.',
        'already_ended' => 'Cet événement est terminé.',
        'already_registered' => 'Vous êtes déjà inscrit à cet événement.',
        'full' => 'Toutes les places sont prises et il n’y a pas de liste d’attente.',
        'unknown_ticket' => 'Code de billet invalide ou appartenant à un autre événement.',
        'ticket_waitlisted' => 'Le titulaire de ce billet est sur la liste d’attente et n’a pas de place.',
        'ticket_cancelled' => 'L’inscription liée à ce billet a été annulée.',
        'already_checked_in' => 'La présence du titulaire de ce billet est déjà enregistrée (à :time).',
        'not_checked_in' => 'La présence de ce membre n’est pas enregistrée.',
        'cannot_remove' => 'Cette inscription ne peut pas être annulée.',
    ],

    'form' => [
        'sections' => [
            'details' => 'Détails de l’événement',
            'schedule' => 'Date',
            'registration' => 'Inscription',
        ],
        'online_url_help' => 'Le lien n’est visible que par les inscrits.',
        'deadline_help' => 'Laissez vide pour garder les inscriptions ouvertes jusqu’au début.',
        'capacity_help' => 'Laissez vide si les places sont illimitées.',
        'is_public_help' => 'Une fois publié, l’événement apparaît sur la page Événements du site public.',
    ],

    'table' => [
        'seats' => 'Places réservées',
        'waitlist' => 'Liste d’attente',
        'public' => 'Sur le site public',
        'more_actions' => 'Autres actions',
        'empty_heading' => 'Aucun événement',
        'empty_description' => 'Créez un événement, puis publiez-le pour ouvrir les inscriptions.',
    ],

    'registrations' => [
        'title' => 'Inscriptions',
        'registered_at' => 'Date d’inscription',
        'empty_heading' => 'Aucune inscription',
        'empty_description' => 'Les inscriptions des membres apparaissent ici une fois l’événement publié.',
    ],

    'check_in' => [
        'heading' => 'Enregistrer la présence d’un participant',
        'help' => 'Scannez le QR code du billet avec l’appareil photo du téléphone ou saisissez le code, puis confirmez.',
        'confirm' => 'Confirmer la présence',
        'success' => 'Présence de :name enregistrée.',
        'progress' => 'Présents : :checked sur :total',
        'checked' => 'Présents',
        'expected' => 'Pas encore arrivés',
        'undo_confirm' => 'Annuler l’enregistrement de la présence de ce membre ?',
        'none_checked' => 'Aucune présence enregistrée pour le moment.',
        'none_expected' => 'Tous les inscrits sont présents.',
    ],

    'export' => [
        'columns' => [
            'name' => 'Nom',
            'email' => 'Adresse e-mail',
            'status' => 'Statut de l’inscription',
            'registered_at' => 'Date d’inscription',
            'checked_in_at' => 'Date de présence',
        ],
    ],

    'widget' => [
        'heading' => 'Mes prochains événements',
        'all' => 'Tous les événements',
        'empty' => 'Aucun événement à venir dans votre agenda.',
    ],

    'notifications' => [
        'open' => 'Voir l’événement',
        'registered' => [
            'title' => 'Vous êtes inscrit à « :event »',
            'body' => 'Date : :date. Votre billet est sur la page de l’événement.',
        ],
        'waitlisted' => [
            'title' => 'Vous êtes sur la liste d’attente de « :event »',
            'body' => 'Date : :date. Nous vous préviendrons si une place se libère.',
        ],
        'promoted' => [
            'title' => 'Une place s’est libérée pour « :event »',
            'body' => 'Vous passez de la liste d’attente aux inscrits. Date : :date.',
        ],
        'reminder' => [
            'title' => 'Rappel : « :event » approche',
            'body' => 'Date : :date. N’oubliez pas votre billet.',
        ],
        'cancelled' => [
            'title' => 'L’événement « :event » est annulé',
            'body' => 'Il était prévu le :date. Nous vous prions de nous en excuser.',
        ],
    ],
];
