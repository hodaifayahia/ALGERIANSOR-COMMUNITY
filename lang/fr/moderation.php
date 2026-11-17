<?php

return [

    /*
    | Community — moderation (Phase 4): reports, inline moderation, the reports queue and the community settings.
    | Owner: p4-moderation.
    */

    'heading' => 'Modération',

    'menu' => [
        'label' => 'Plus d’options',
    ],

    'actions' => [
        'report' => [
            'label' => 'Signaler',
            'heading_post' => 'Signaler une publication',
            'heading_comment' => 'Signaler un commentaire',
            'description' => 'Votre signalement est transmis aux modérateurs ; votre nom n’est pas communiqué à l’auteur. Choisissez le motif le plus proche.',
            'submit' => 'Envoyer le signalement',
            'details' => 'Précisions (facultatif)',
            'details_help' => 'Ce qui aidera les modérateurs à comprendre le problème, en 500 caractères au plus.',
        ],
        'hide' => [
            'label' => 'Masquer',
            'heading' => 'Masquer le contenu',
            'description' => 'Seuls son auteur et les modérateurs de l’espace le verront désormais ; ses signalements ouverts sont considérés comme traités.',
            'submit' => 'Masquer',
        ],
        'unhide' => [
            'label' => 'Rendre visible',
            'heading' => 'Rendre le contenu visible',
            'description' => 'Le contenu sera de nouveau visible par tous les membres de l’espace. S’il avait été masqué automatiquement, ses signalements ouverts sont classés sans suite.',
            'submit' => 'Rendre visible',
        ],
        'remove' => [
            'label' => 'Supprimer',
            'heading' => 'Supprimer le contenu',
            'description' => 'Le contenu est retiré de l’espace et ses signalements ouverts sont considérés comme traités. L’administration de la plateforme peut le restaurer si nécessaire.',
            'submit' => 'Supprimer',
        ],
    ],

    'notifications' => [
        'reported' => 'Merci, votre signalement a été transmis aux modérateurs.',
        'hidden' => 'Le contenu a été masqué.',
        'unhidden' => 'Le contenu est de nouveau visible.',
        'removed' => 'Le contenu a été supprimé.',
        'auto_hidden' => [
            'title_post' => 'Une publication a été masquée automatiquement après plusieurs signalements',
            'title_comment' => 'Un commentaire a été masqué automatiquement après plusieurs signalements',
            'body_post' => 'La publication « :title » de l’espace :space attend votre vérification.',
            'body_comment' => 'Un commentaire sur la publication « :title » de l’espace :space attend votre vérification.',
            'action' => 'Vérifier',
        ],
    ],

    'notice' => [
        'post' => [
            'automatic' => 'Cette publication a été masquée automatiquement après plusieurs signalements ; les autres membres ne la voient pas tant que vous ne l’avez pas vérifiée.',
            'manual' => 'Un modérateur a masqué cette publication : seuls son auteur et les modérateurs de l’espace la voient.',
            'author' => 'Votre publication est masquée pour les autres membres en attendant sa vérification par les modérateurs de l’espace.',
        ],
        'comment' => [
            'automatic' => 'Ce commentaire a été masqué automatiquement après plusieurs signalements ; les autres membres ne le voient pas tant que vous ne l’avez pas vérifié.',
            'manual' => 'Un modérateur a masqué ce commentaire : seuls son auteur et les modérateurs de l’espace le voient.',
            'author' => 'Votre commentaire est masqué pour les autres membres en attendant sa vérification par les modérateurs de l’espace.',
        ],
    ],

    'admin' => [
        'navigation' => 'Signalements',
        'navigation_badge' => 'Signalements ouverts',
        'record_title' => 'Signalement de contenu',
        'subheading' => 'Les signalements des membres sur les publications et les commentaires. Chaque action porte sur tous les signalements ouverts du même contenu.',
        'fields' => [
            'target_type' => 'Type de contenu',
            'excerpt' => 'Contenu',
            'open_reports' => 'Signalements ouverts sur le contenu',
            'status' => 'Statut du signalement',
            'reported_at' => 'Signalé le',
            'target_missing' => 'Le contenu n’existe plus',
            'target_state' => 'État du contenu',
            'author' => 'Auteur du contenu',
            'published_at' => 'Publié le',
            'none' => 'Non renseigné',
            'conversation' => 'Conversation',
        ],
        'sections' => [
            'target' => 'Contenu signalé',
            'context' => 'Contexte',
            'reports' => 'Tous les signalements de ce contenu',
        ],
        'states' => [
            'visible' => 'Visible',
            'hidden' => 'Masqué par un modérateur',
            'auto_hidden' => 'Masqué automatiquement',
            'removed' => 'Supprimé',
            'missing' => 'Introuvable',
        ],
        'actions' => [
            'more' => 'Traitement',
            'note_help' => 'Note interne enregistrée avec les signalements, invisible pour les membres. 500 caractères au plus.',
            'dismiss' => [
                'label' => 'Classer sans suite',
                'heading' => 'Classer les signalements sans suite',
                'description' => 'Le contenu est acceptable : tous ses signalements ouverts sont fermés, et il redevient visible s’il avait été masqué automatiquement.',
                'submit' => 'Classer sans suite',
            ],
            'hide' => [
                'label' => 'Masquer le contenu',
                'heading' => 'Masquer le contenu',
                'description' => 'Le contenu reste masqué pour les membres (sauf son auteur et les modérateurs de l’espace) et tous ses signalements ouverts sont considérés comme traités.',
                'submit' => 'Masquer',
            ],
            'remove' => [
                'label' => 'Supprimer le contenu',
                'heading' => 'Supprimer le contenu',
                'description' => 'Le contenu est retiré de l’espace et tous ses signalements ouverts sont considérés comme traités.',
                'submit' => 'Supprimer',
            ],
            'ban_author' => [
                'label' => 'Bannir l’auteur de l’espace',
                'heading' => 'Bannir l’auteur de l’espace',
                'description' => 'L’auteur ne pourra plus participer à cet espace ; le contenu est masqué et ses signalements ouverts sont considérés comme traités.',
                'submit' => 'Bannir et masquer',
            ],
            'dismiss_message' => [
                'label' => 'Classer sans suite',
                'heading' => 'Classer sans suite les signalements du message',
                'description' => 'Le message est acceptable : tous ses signalements ouverts sont fermés sans action.',
                'submit' => 'Classer sans suite',
            ],
            'remove_message' => [
                'label' => 'Supprimer le message',
                'heading' => 'Supprimer le message pour tous',
                'description' => 'Le texte et les pièces jointes sont supprimés, les participants voient « Ce message a été supprimé » et ses signalements ouverts sont considérés comme traités.',
                'submit' => 'Supprimer',
            ],
        ],
        'notifications' => [
            'dismissed' => 'Les signalements ont été classés sans suite.',
            'hidden' => 'Le contenu a été masqué et les signalements traités.',
            'removed' => 'Le contenu a été supprimé et les signalements traités.',
            'banned' => 'L’auteur a été banni de l’espace et le contenu masqué.',
        ],
        'empty_state' => [
            'heading' => 'Aucun signalement',
            'description' => 'Les signalements des membres sur les publications et les commentaires apparaîtront ici.',
        ],
    ],

    'settings' => [
        'sections' => [
            'words' => [
                'heading' => 'Expressions interdites',
                'description' => 'Toute publication ou tout commentaire contenant l’une de ces expressions comme mot entier est refusé, sans que l’expression soit citée au membre. Inutile d’ajouter les variantes d’accents, de casse, de voyelles arabes, l’article « ال » ou les particules attachées : le filtre les reconnaît. Évitez les mots ayant un sens courant et neutre.',
            ],
            'reports' => [
                'heading' => 'Signalements',
                'description' => 'Dès que les signalements ouverts d’une publication ou d’un commentaire atteignent ce seuil, il est masqué automatiquement et les modérateurs de l’espace sont avertis pour le vérifier.',
            ],
        ],
        'fields' => [
            'banned_words_ar' => [
                'label' => 'Expressions interdites en arabe',
                'helper' => 'Appuyez sur Entrée ou sur la virgule après chaque expression. Au plus 200 expressions de 60 caractères chacune.',
            ],
            'banned_words_fr' => [
                'label' => 'Expressions interdites en français',
                'helper' => 'Appuyez sur Entrée ou sur la virgule après chaque expression. Au plus 200 expressions de 60 caractères chacune.',
            ],
            'auto_hide_threshold' => [
                'label' => 'Signalements avant masquage automatique',
                'helper' => 'Entre 2 et 20.',
            ],
            'placeholder' => 'Ajouter une expression',
        ],
    ],

];
