<?php

return [

    /*
    | Community module (Phase 4) — shared strings owned by the core. Feature strings live in spaces.php, posts.php,
    | comments.php, moderation.php and community-admin.php.
    */

    'nav' => [
        'feed' => 'Ma communauté',
        'spaces' => 'Espaces et clubs',
        'space' => 'Espace',
        'post' => 'Publication',
    ],

    'access_help' => [
        'open' => 'Tout membre de votre établissement peut rejoindre l’espace directement et lire les publications.',
        'request' => 'La demande d’adhésion est envoyée au responsable de l’espace ou à ses coordinateurs pour approbation.',
        'invite' => 'Cet espace n’est visible que par ses membres et les personnes invitées à le rejoindre.',
    ],

    'common' => [
        'members_count' => 'Membres : :count',
        'reading_minutes' => 'Temps de lecture (minutes) : :minutes',
        'empty_heading' => 'Rien pour le moment',
        'empty_description' => 'Le contenu apparaîtra ici dès qu’il sera disponible.',
        'edited' => 'Modifié',
        'deleted_member' => 'Membre supprimé',
    ],

    'errors' => [
        'banned_words' => 'Le texte contient des expressions non acceptées dans la communauté. Modifiez-le puis réessayez.',
        'too_long' => 'Le texte est trop long. Nombre maximal de caractères : :max.',
        'rate_limited' => 'Vous avez effectué cette action trop souvent en peu de temps. Réessayez dans un instant.',
        'muted' => 'Votre participation à cet espace est suspendue temporairement : vous ne pouvez ni publier ni commenter pour le moment.',
        'banned' => 'Vous ne pouvez plus participer à cet espace.',
        'comments_closed' => 'Les commentaires sont fermés pour cette publication.',
        'poll_closed' => 'Le vote de ce sondage est terminé.',
        'not_member' => 'Rejoignez d’abord l’espace pour y participer.',
        'already_reported' => 'Vous avez déjà signalé ce contenu ; votre signalement est en cours d’examen.',
        'not_allowed' => 'Vous ne pouvez pas effectuer cette action.',
    ],

    'notifications' => [
        'mentioned' => [
            'title' => ':name vous a mentionné',
            'body_post' => 'Dans la publication « :title » de l’espace :space.',
            'body_comment' => 'Dans un commentaire sur la publication « :title » de l’espace :space.',
            'action' => 'Voir',
        ],
    ],

];
