<?php

return [
    /*
    | Messaging (Phases 5-6): the messages page, its actions and the refusals of the messaging services.
    */
    'deleted_message' => 'Ce message a été supprimé',
    'unknown_member' => 'Membre inconnu',
    'badge_tooltip' => 'Conversations avec des messages non lus',

    'indicator' => [
        'label' => 'Messages',
        'unread' => '{0} Aucun nouveau message|{1} 1 conversation avec des messages non lus|[2,*] :count conversations avec des messages non lus',
    ],

    'list' => [
        'heading' => 'Conversations',
        'search' => 'Rechercher une conversation',
        'unread' => 'Messages non lus :',
        'no_messages' => 'Aucun message pour le moment',
        'empty_heading' => 'Aucune conversation pour le moment',
        'empty_description' => 'Commencez une conversation avec un enseignant ou un camarade avec qui vous partagez un espace, un événement ou une initiative.',
    ],

    'thread' => [
        'heading' => 'Conversation',
        'none_heading' => 'Choisissez une conversation',
        'none_description' => 'Choisissez une conversation dans la liste ou commencez-en une nouvelle.',
        'back' => 'Retour aux conversations',
        'participants' => 'Participants : :count',
        'show_participants' => 'Participants',
        'group_admin' => 'Administrateur du groupe',
        'menu' => 'Options de la conversation',
        'message_menu' => 'Options du message',
        'load_older' => 'Afficher les messages plus anciens',
        'edited' => 'modifié',
        'empty' => 'Aucun message dans cette conversation pour le moment.',
        'attachment_only' => 'Pièce jointe',
        'cannot_send' => 'Vous ne pouvez pas écrire dans cette conversation : l’un des deux membres a bloqué l’autre ou l’a quittée.',
    ],

    'composer' => [
        'placeholder' => 'Écrivez votre message…',
        'send' => 'Envoyer',
        'files_help' => 'Images ou PDF, :count fichiers au maximum, :kb Ko au maximum par fichier.',
    ],

    'fields' => [
        'type' => 'Type de conversation',
        'members' => 'Membres',
        'title' => 'Nom du groupe',
        'body' => 'Texte du message',
        'report_details' => 'Précisions (facultatif)',
    ],

    'actions' => [
        'new' => [
            'label' => 'Nouvelle conversation',
            'heading' => 'Commencer une conversation',
            'submit' => 'Commencer',
        ],
        'rename' => ['label' => 'Renommer le groupe'],
        'add' => ['label' => 'Ajouter des participants', 'submit' => 'Ajouter'],
        'remove' => ['label' => 'Retirer du groupe', 'heading' => 'Retirer ce membre du groupe ?'],
        'leave' => [
            'label' => 'Quitter le groupe',
            'heading' => 'Quitter le groupe ?',
            'description' => 'Vous ne recevrez plus les messages de ce groupe et n’y reviendrez que si un administrateur vous ajoute.',
        ],
        'clear' => [
            'label' => 'Effacer la conversation',
            'heading' => 'Effacer la conversation chez vous ?',
            'description' => 'Les messages actuels sont masqués pour vous seul ; les autres participants les voient toujours.',
        ],
        'block' => [
            'label' => 'Bloquer ce membre',
            'heading' => 'Bloquer ce membre ?',
            'description' => 'Aucun de vous deux ne pourra écrire à l’autre ni commencer une conversation tant que le blocage est actif.',
        ],
        'unblock' => ['label' => 'Débloquer', 'heading' => 'Débloquer ce membre ?'],
        'edit' => ['label' => 'Modifier', 'heading' => 'Modifier le message'],
        'delete_for_me' => ['label' => 'Supprimer pour moi', 'heading' => 'Supprimer le message pour vous seulement ?'],
        'delete_for_everyone' => [
            'label' => 'Supprimer pour tous',
            'heading' => 'Supprimer le message pour tous ?',
            'description' => 'Le texte et les pièces jointes sont supprimés ; les participants voient « Ce message a été supprimé ».',
        ],
        'report' => [
            'label' => 'Signaler le message',
            'heading' => 'Signaler un message',
            'description' => 'Les modérateurs voient uniquement ce message, jamais la conversation entière.',
            'submit' => 'Envoyer le signalement',
        ],
    ],

    'notifications' => [
        'renamed' => 'Le groupe a été renommé.',
        'added' => 'Participants ajoutés : :count',
        'removed' => 'Le membre a été retiré du groupe.',
        'left' => 'Vous avez quitté le groupe.',
        'cleared' => 'La conversation a été effacée chez vous.',
        'blocked' => 'Le membre a été bloqué.',
        'unblocked' => 'Le blocage a été levé.',
        'edited' => 'Le message a été modifié.',
        'deleted' => 'Le message a été supprimé.',
        'reported' => 'Merci, votre signalement a été transmis aux modérateurs.',
    ],

    'errors' => [
        'not_found' => 'Cette conversation ou ce message n’est pas disponible.',
        'not_allowed' => 'Vous n’êtes pas autorisé à effectuer cette action.',
        'cannot_start' => 'Vous ne pouvez pas commencer une conversation avec ce membre.',
        'cannot_add' => 'Vous ne pouvez pas ajouter :name au groupe.',
        'cannot_remove_self' => 'Vous ne pouvez pas vous retirer vous-même ; quittez plutôt le groupe.',
        'cannot_block' => 'Ce membre ne peut pas être bloqué.',
        'members_required' => 'Choisissez au moins un membre.',
        'group_full' => 'Nombre maximal de participants : :count',
        'title_required' => 'Le nom du groupe est obligatoire.',
        'empty' => 'Écrivez un message ou joignez un fichier.',
        'too_long' => 'Longueur maximale du message : :count caractères',
        'too_many_files' => 'Nombre maximal de pièces jointes : :count',
        'invalid_file' => 'Type de fichier refusé : images et PDF uniquement.',
        'invalid_file_size' => 'Pièces jointes acceptées : images ou PDF, :kb Ko au maximum par fichier.',
        'already_reported' => 'Vous avez déjà signalé ce message.',
        'rate_limited' => 'Trop de tentatives, réessayez dans :seconds secondes.',
    ],
];
