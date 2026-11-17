<?php

return [

    /*
    | Community — comments, replies and best answers (Phase 4). Owner: p4-comments.
    */

    'heading' => 'Commentaires',
    'count' => 'Commentaires : :count',
    'replies_label' => 'Réponses',
    'reactions_label' => 'Réactions',
    'best_answer' => 'Meilleure réponse',
    'hidden_badge' => 'Masqué',
    'load_more' => 'Afficher les commentaires plus anciens',
    'earlier' => 'Commentaires plus anciens non affichés : :count',
    'hidden_notice' => 'Ce commentaire est masqué pour les autres membres en attendant l’examen des coordinateurs de l’espace.',

    'composer' => [
        'label' => 'Ajouter un commentaire',
    ],

    'fields' => [
        'body' => 'Texte du commentaire',
        'body_placeholder' => 'Écrivez votre commentaire… Tapez @ pour mentionner un membre',
    ],

    'actions' => [
        'send' => 'Publier le commentaire',
        'reply' => 'Répondre',
        'reply_heading' => 'Répondre au commentaire',
        'edit' => 'Modifier',
        'edit_heading' => 'Modifier le commentaire',
        'save' => 'Enregistrer les modifications',
        'delete' => 'Supprimer',
        'delete_heading' => 'Supprimer le commentaire',
        'delete_description' => 'Le commentaire et ses réponses seront supprimés. Cette action est définitive.',
        'mark_best' => 'Choisir comme meilleure réponse',
        'clear_best' => 'Retirer la meilleure réponse',
        'clear_best_heading' => 'Retirer la meilleure réponse',
        'more' => 'Options du commentaire',
    ],

    'notifications_ui' => [
        'created' => 'Votre commentaire est publié.',
        'replied' => 'Votre réponse est publiée.',
        'updated' => 'Modifications enregistrées.',
        'deleted' => 'Commentaire supprimé.',
        'best_marked' => 'Le commentaire est choisi comme meilleure réponse.',
        'best_cleared' => 'La meilleure réponse a été retirée.',
    ],

    'empty' => [
        'heading' => 'Aucun commentaire pour l’instant',
        'description' => 'Soyez le premier à donner votre avis sur cette publication.',
    ],

    'errors' => [
        'empty' => 'Écrivez le texte du commentaire avant de le publier.',
    ],

    'notifications' => [
        'action' => 'Voir',
        'new_comment' => [
            'title' => ':name a commenté votre publication',
            'body' => 'Sur la publication « :title » dans l’espace :space.',
        ],
        'new_reply' => [
            'title' => ':name a répondu à votre commentaire',
            'body' => 'Dans la publication « :title » de l’espace :space.',
        ],
        'best_answer' => [
            'title' => ':name a choisi votre commentaire comme meilleure réponse',
            'body' => 'À la question « :title » dans l’espace :space.',
        ],
    ],

];
