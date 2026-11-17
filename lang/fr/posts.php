<?php

return [

    /*
    | Community — posts and feed (Phase 4). Owner: p4-posts.
    */

    'heading' => 'Publications',

    'feed' => [
        'subheading' => 'Suivez les discussions de vos espaces et partagez vos questions et expériences avec les membres de votre établissement.',
        'tabs_label' => 'Onglets de la communauté',
        'type_filter' => 'Type de publication',
        'all_types' => 'Tous les types',
        'load_more' => 'Afficher plus',
        'new_posts' => 'Nouvelles publications : :count — cliquez pour les afficher',
        'browse_spaces' => 'Découvrir les espaces',
        'empty' => [
            'latest' => [
                'heading' => 'Aucune publication pour l’instant',
                'description' => 'Rejoignez un espace ouvert ou créez la première publication pour lancer la discussion.',
            ],
            'popular' => [
                'heading' => 'Aucune publication populaire cette semaine',
                'description' => 'Les publications les plus actives des sept derniers jours apparaissent ici.',
            ],
            'spaces' => [
                'heading' => 'Aucune publication dans vos espaces',
                'description' => 'Rejoignez des espaces qui vous intéressent pour voir leurs publications ici.',
            ],
            'saved' => [
                'heading' => 'Aucune publication enregistrée',
                'description' => 'Enregistrez les publications que vous voulez relire : elles apparaîtront ici.',
            ],
            'space' => [
                'heading' => 'Aucune publication dans cet espace',
                'description' => 'Soyez le premier à lancer la discussion.',
            ],
        ],
    ],

    'fields' => [
        'space' => 'Espace',
        'type' => 'Type de publication',
        'title' => 'Titre',
        'body' => 'Texte',
        'link_url' => 'Lien',
        'attachments' => 'Pièces jointes',
        'poll_options' => 'Options du sondage',
        'poll_option' => 'Option',
        'poll_allows_multiple' => 'Autoriser plusieurs choix',
        'poll_closes_at' => 'Fin du vote',
    ],

    'help' => [
        'resource' => 'Ajoutez un lien ou au moins un fichier.',
        'attachments' => 'Nombre maximal de fichiers : :count ; taille maximale par fichier (Mo) : :size. Formats acceptés : PDF, DOCX, PPTX, XLSX, ODT et images JPEG, PNG, WEBP.',
        'poll_locked' => 'Les options ne peuvent plus être modifiées après le premier vote.',
        'poll_closes_at' => 'Facultatif. Durée maximale (jours) : :days.',
    ],

    'composer' => [
        'heading' => 'Nouvelle publication',
        'edit_heading' => 'Modifier la publication',
    ],

    'actions' => [
        'create' => 'Nouvelle publication',
        'publish' => 'Publier',
        'edit' => 'Modifier',
        'delete' => 'Supprimer',
        'delete_heading' => 'Supprimer la publication',
        'delete_description' => 'La publication et ses commentaires seront retirés de l’espace. Voulez-vous continuer ?',
        'add_option' => 'Ajouter une option',
        'pin' => 'Épingler en haut de l’espace',
        'unpin' => 'Désépingler',
        'close_comments' => 'Fermer les commentaires',
        'open_comments' => 'Rouvrir les commentaires',
        'save' => 'Enregistrer la publication',
        'unsave' => 'Retirer des enregistrements',
        'vote' => 'Voter',
        'change_vote' => 'Modifier mon vote',
        'more' => 'Autres actions',
        'open_post' => 'Ouvrir la publication',
    ],

    'card' => [
        'pinned' => 'Épinglée',
        'comments' => 'Commentaires : :count',
        'comments_closed' => 'Commentaires fermés',
        'in_space' => 'Dans l’espace :space',
        'attachments' => 'Pièces jointes',
        'open_link' => 'Ouvrir le lien',
        'download' => 'Télécharger :name',
    ],

    'poll' => [
        'votes_total' => 'Nombre de votes : :count',
        'closes_at' => 'Fin du vote le :date',
        'closed' => 'Vote terminé',
        'results_after_vote' => 'Les résultats s’affichent après votre vote.',
        'multiple_hint' => 'Vous pouvez choisir plusieurs options.',
        'your_choice' => 'Votre choix',
        'anonymous' => 'Le vote est anonyme.',
    ],

    'reactions' => [
        'label' => 'Réactions',
    ],

    'notifications' => [
        'created' => 'Votre publication est en ligne',
        'updated' => 'Modifications enregistrées',
        'deleted' => 'Publication supprimée',
        'saved' => 'Publication ajoutée à vos enregistrements',
        'unsaved' => 'Publication retirée de vos enregistrements',
        'voted' => 'Votre vote est enregistré',
        'pinned' => 'Publication épinglée en haut de l’espace',
        'unpinned' => 'Publication désépinglée',
        'comments_closed' => 'Commentaires fermés sur la publication',
        'comments_opened' => 'Commentaires rouverts sur la publication',
    ],

    'errors' => [
        'pin_limit' => 'L’espace a atteint le nombre maximal de publications épinglées (:max). Désépinglez-en une d’abord.',
        'pin_hidden' => 'Une publication masquée ne peut pas être épinglée.',
        'invalid_vote' => 'Choisissez une option valide du sondage.',
        'poll_options_count' => 'Nombre d’options du sondage non valide : minimum :min, maximum :max, sans doublon.',
        'poll_deadline' => 'La fin du vote doit être dans le futur ; durée maximale (jours) : :days.',
    ],

];
