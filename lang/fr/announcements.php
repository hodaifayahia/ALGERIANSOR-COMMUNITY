<?php

return [
    'empty' => 'Aucune annonce pour le moment.',
    'empty_description' => 'Les annonces qui vous sont adressées par l’université, votre établissement et vos espaces apparaîtront ici.',
    'list_heading' => 'Annonces en cours',
    'select_prompt' => 'Choisissez une annonce dans la liste pour la lire.',
    'unread' => 'Nouveau',
    'needs_ack' => 'En attente de votre confirmation',
    'ack_help' => 'L’auteur vous demande de confirmer que vous avez pris connaissance de cette annonce.',
    'acknowledged_on' => 'Lecture confirmée le :date',
    'published_on' => 'Publiée le :date',
    'expires_on' => 'Expire le :date',
    'national' => 'Annonce nationale',
    'attachments' => 'Pièces jointes',
    'badge_tooltip' => 'Annonces en attente de votre confirmation',
    'list_separator' => ', ',

    'actions' => [
        'acknowledge' => 'J’en ai pris connaissance',
        'back' => 'Retour à la liste',
        'view_all' => 'Toutes les annonces',
    ],

    'flash' => [
        'acknowledged' => 'Merci, votre confirmation a été enregistrée.',
        'not_available' => 'Cette annonce n’est plus disponible.',
    ],

    'widget' => [
        'heading' => 'Dernières annonces',
    ],

    'status' => [
        'scheduled' => 'Programmée',
        'active' => 'En cours',
        'expired' => 'Expirée',
    ],

    'admin' => [
        'empty' => 'Aucune annonce pour l’instant.',
        'national' => 'Nationale (tous les établissements)',
        'sections' => [
            'content' => 'Contenu de l’annonce',
            'audience' => 'Public visé',
            'schedule' => 'Publication et expiration',
            'attachments' => 'Pièces jointes',
        ],
        'fields' => [
            'national' => 'Tous les établissements (annonce nationale)',
            'institution_help' => 'Laissez vide pour une annonce nationale adressée à tous les établissements. L’établissement ne peut plus être modifié après la création.',
            'priority_help' => 'Les annonces urgentes sont envoyées par e-mail à tous, quelles que soient leurs préférences.',
            'requires_acknowledgement_help' => 'Chaque destinataire est invité à cliquer sur « J’en ai pris connaissance » ; suivez les réponses dans le rapport de lecture.',
            'audience_locked' => 'L’annonce a été envoyée : son public ne peut plus être modifié.',
            'teacher_audience_help' => 'Vos annonces s’adressent aux membres de l’un des espaces que vous modérez.',
            'publish_at_help' => 'Laissez vide pour publier immédiatement ; l’annonce est envoyée à son public en quelques minutes.',
            'expires_at_help' => 'Après cette date, l’annonce disparaît des pages des membres. Laissez vide pour la garder visible.',
            'attachments_help' => 'Jusqu’à :count fichiers (PDF, Word, PowerPoint, Excel ou images), :size Mo chacun.',
            'target' => 'Sélection',
            'author' => 'Auteur',
            'not_sent' => 'Pas encore envoyée',
        ],
        'columns' => [
            'status' => 'Statut',
            'immediately' => 'Immédiate',
            'acknowledged' => 'Confirmations',
            'acknowledged_of' => ':count sur :total',
        ],
        'report' => [
            'heading' => 'Rapport de lecture',
            'summary' => 'Public visé : :audience · Lue : :read · Confirmée : :acknowledged',
            'read' => 'Lue',
            'not_read' => 'Pas encore lue',
            'not_acknowledged' => 'Pas encore confirmée',
            'filter_not_acknowledged' => 'Non confirmée',
            'empty' => 'Le public visé ne compte aucun membre.',
        ],
    ],

    'validation' => [
        'invalid_target' => 'Ce choix n’est pas valide pour cette annonce.',
        'space_not_moderated' => 'Choisissez un espace que vous modérez.',
        'expires_after' => 'La date d’expiration doit être postérieure à la date de publication.',
    ],

    'notifications' => [
        'published' => [
            'title' => 'Nouvelle annonce : :title',
            'title_urgent' => 'Annonce urgente : :title',
            'action' => 'Lire l’annonce',
        ],
    ],
];
