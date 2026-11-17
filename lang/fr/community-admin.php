<?php

return [

    /*
    | Communauté — administration (Phase 4) : ressource des espaces et clubs, leurs membres et publications.
    | Responsable : p4-admin.
    */

    'heading' => 'Administration de la communauté',

    'sections' => [
        'details' => 'Espace',
        'texts' => 'Description et règles',
        'cover' => 'Image de couverture',
    ],

    'fields' => [
        'institution_help' => 'L’espace appartient définitivement à cet établissement : seuls ses membres peuvent y participer.',
        'kind_help' => 'Un club fonctionne comme un espace, et ses membres peuvent en plus occuper les fonctions de président, secrétaire général et trésorier.',
        'owner_help' => 'Un enseignant ou un étudiant actif de l’établissement. En cas de changement, l’ancien responsable devient coordinateur.',
        'cover_help' => 'Image JPEG, PNG ou WebP. Taille maximale en Mo : :size.',
    ],

    'table' => [
        'no_owner' => 'Aucun responsable',
        'posts' => 'Publications',
        'more_actions' => 'Plus d’actions',
    ],

    'empty_state' => [
        'heading' => 'Aucun espace pour le moment',
        'description' => 'Créez le premier espace ou club pour que les membres puissent échanger.',
    ],

    'validation' => [
        'not_participant' => 'Choisissez un enseignant ou un étudiant actif de l’établissement de l’espace.',
    ],

    'members' => [
        'title' => 'Membres',
        'empty_heading' => 'Aucun membre pour le moment',
        'empty_description' => 'Ajoutez des membres ou attendez qu’ils rejoignent l’espace.',
        'fields' => [
            'user' => 'Membre',
            'user_help' => 'Recherchez par nom ou adresse e-mail parmi les enseignants et étudiants actifs de l’établissement.',
            'office_help' => 'Une fonction n’a qu’un seul titulaire : l’attribuer la retire au titulaire précédent.',
            'no_office' => 'Aucune fonction',
            'duration' => 'Durée',
        ],
        'actions' => [
            'add' => 'Ajouter un membre',
            'change_role' => 'Changer le rôle',
            'assign_office' => 'Fonction au club',
            'mute' => 'Suspendre la participation',
            'mute_description' => 'Le membre continue de lire l’espace mais ne peut ni publier ni commenter jusqu’à la fin de la période.',
            'unmute' => 'Rétablir la participation',
            'ban' => 'Bannir de l’espace',
            'ban_description' => 'Le membre perd l’accès à l’espace et ne peut plus le voir.',
            'unban' => 'Lever le bannissement',
            'unban_description' => 'Le membre voit de nouveau l’espace et peut demander à le rejoindre.',
            'remove' => 'Retirer de l’espace',
            'remove_description' => 'Le membre quitte l’espace ; il pourra le rejoindre plus tard selon son mode d’accès.',
        ],
        'notifications' => [
            'added' => 'Membre ajouté',
            'role_changed' => 'Rôle modifié',
            'office_assigned' => 'Fonction au club mise à jour',
            'muted' => 'Participation suspendue',
            'unmuted' => 'Participation rétablie',
            'banned' => 'Membre banni de l’espace',
            'unbanned' => 'Bannissement levé',
            'removed' => 'Membre retiré',
        ],
    ],

    'posts' => [
        'title' => 'Publications',
        'untitled' => 'Publication sans titre',
        'no_body' => 'Cette publication n’a pas de texte.',
        'empty_heading' => 'Aucune publication pour le moment',
        'empty_description' => 'Les publications de cet espace apparaîtront ici.',
        'fields' => [
            'author' => 'Auteur',
            'hidden' => 'Masquée',
            'removed_at' => 'Supprimée le',
            'note' => 'Note (facultative)',
            'note_help' => 'Conservée dans le journal d’audit avec la décision ; l’auteur ne la voit pas.',
        ],
        'actions' => [
            'view' => 'Voir la publication',
            'close' => 'Fermer',
            'hide' => 'Masquer',
            'hide_description' => 'Seuls l’auteur et les modérateurs de l’espace verront encore la publication. Ses signalements ouverts sont marqués comme traités.',
            'unhide' => 'Afficher de nouveau',
            'unhide_description' => 'La publication redevient visible pour les membres de l’espace.',
            'remove' => 'Supprimer',
            'remove_description' => 'La publication disparaît de la communauté ; elle peut être restaurée depuis cette liste.',
            'restore' => 'Restaurer',
        ],
        'notifications' => [
            'hidden' => 'Publication masquée',
            'unhidden' => 'Publication de nouveau visible',
            'removed' => 'Publication supprimée',
            'restored' => 'Publication restaurée',
        ],
    ],

];
