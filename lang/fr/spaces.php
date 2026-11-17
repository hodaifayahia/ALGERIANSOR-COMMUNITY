<?php

return [

    /*
    | Community — spaces and clubs (Phase 4). Owner: p4-spaces.
    */

    'heading' => 'Espaces et clubs',

    'directory' => [
        'subheading' => 'Rejoignez les espaces de votre établissement, participez aux clubs et répondez à vos invitations.',
        'tabs_label' => 'Listes des espaces',
        'search_label' => 'Rechercher un espace par son nom',
        'search_placeholder' => 'Rechercher par nom…',
        'load_more' => 'Afficher plus d’espaces',
        'empty' => [
            'mine' => [
                'heading' => 'Vous n’avez rejoint aucun espace',
                'description' => 'Découvrez les espaces de votre établissement et rejoignez ceux qui vous intéressent.',
                'action' => 'Découvrir les espaces',
            ],
            'discover' => [
                'heading' => 'Aucun nouvel espace à découvrir',
                'description' => 'Vous avez déjà rejoint tous les espaces ouverts. Les nouveaux espaces apparaîtront ici.',
            ],
            'clubs' => [
                'heading' => 'Aucun club pour le moment',
                'description' => 'Les clubs de votre établissement apparaîtront ici dès que l’administration les aura créés.',
            ],
            'invitations' => [
                'heading' => 'Aucune invitation en attente',
                'description' => 'Lorsque quelqu’un vous invite dans un espace, l’invitation apparaît ici.',
            ],
            'search' => [
                'heading' => 'Aucun espace ne correspond à votre recherche',
                'description' => 'Vérifiez l’orthographe ou essayez un autre mot.',
            ],
        ],
    ],

    'tabs' => [
        'mine' => 'Mes espaces',
        'discover' => 'Découvrir',
        'clubs' => 'Clubs',
        'invitations' => 'Invitations',
    ],

    'states' => [
        'owner' => 'Responsable de l’espace',
        'moderator' => 'Coordinateur',
        'member' => 'Membre',
        'pending' => 'Demande en attente',
        'invited' => 'Invité',
        'muted_until' => 'Participation suspendue jusqu’au :date',
    ],

    'actions' => [
        'create' => 'Créer un espace',
        'create_heading' => 'Créer un espace',
        'create_description' => 'Vous en serez le responsable : vous pourrez ensuite inviter vos étudiants et nommer des coordinateurs.',
        'create_submit' => 'Créer l’espace',
        'edit' => 'Modifier l’espace',
        'edit_heading' => 'Modifier l’espace',
        'delete' => 'Supprimer l’espace',
        'open' => 'Ouvrir',
        'join' => 'Rejoindre',
        'request' => 'Demander à rejoindre',
        'cancel_request' => 'Retirer ma demande',
        'accept' => 'Accepter l’invitation',
        'decline' => 'Décliner',
        'leave' => 'Quitter l’espace',
        'invite' => 'Inviter des membres',
    ],

    'member_actions' => [
        'approve' => 'Accepter',
        'reject' => 'Refuser',
        'changeRole' => 'Rôle',
        'assignOffice' => 'Fonction',
        'mute' => 'Suspendre',
        'unmute' => 'Rétablir la participation',
        'ban' => 'Bannir',
        'unban' => 'Lever le bannissement',
        'remove' => 'Retirer',
        'withdrawInvitation' => 'Retirer l’invitation',
    ],

    'modals' => [
        'leave' => [
            'heading' => 'Quitter cet espace ?',
            'description' => 'Vous ne pourrez plus y publier. Vous pourrez le rejoindre de nouveau plus tard, selon son mode d’accès.',
        ],
        'delete' => [
            'heading' => 'Supprimer cet espace ?',
            'description' => 'L’espace et ses publications ne seront plus visibles des membres. L’administration peut le restaurer si besoin.',
        ],
        'invite' => [
            'heading' => 'Inviter des membres',
            'description' => 'Choisissez des enseignants ou des étudiants de votre établissement. Ils recevront une invitation qu’ils pourront accepter ou décliner.',
            'field' => 'Membres à inviter',
            'submit' => 'Envoyer les invitations',
        ],
        'reject' => [
            'heading' => 'Refuser cette demande ?',
        ],
        'role' => [
            'field' => 'Rôle dans l’espace',
        ],
        'office' => [
            'description' => 'Une fonction est un titre dans le club ; chaque fonction n’a qu’un seul titulaire.',
            'field' => 'Fonction au club',
            'none' => 'Aucune fonction',
        ],
        'mute' => [
            'description' => 'Le membre peut toujours lire, mais ne peut ni publier ni commenter pendant cette période.',
            'field' => 'Durée',
        ],
        'ban' => [
            'heading' => 'Bannir ce membre ?',
            'description' => 'Le membre ne verra plus l’espace et ne pourra plus y participer tant que le bannissement n’est pas levé.',
        ],
        'unban' => [
            'heading' => 'Lever le bannissement ?',
            'description' => 'Le membre verra de nouveau l’espace et pourra le rejoindre selon son mode d’accès.',
        ],
        'remove' => [
            'heading' => 'Retirer ce membre ?',
            'description' => 'Le membre quitte l’espace ; ses publications restent.',
        ],
    ],

    'toasts' => [
        'created' => 'Votre espace a été créé',
        'updated' => 'L’espace a été mis à jour',
        'deleted' => 'L’espace a été supprimé',
        'joined' => 'Bienvenue dans « :space »',
        'requested' => 'Votre demande pour rejoindre « :space » a été envoyée',
        'request_cancelled' => 'Votre demande a été retirée',
        'accepted' => 'Bienvenue dans « :space »',
        'declined' => 'L’invitation a été déclinée',
        'left' => 'Vous avez quitté « :space »',
        'invited' => 'Invitations envoyées. Nombre d’invitations : :count',
        'invited_none' => 'Aucune invitation envoyée : les membres choisis sont déjà dans l’espace ou ne peuvent pas le rejoindre.',
        'approved' => 'La demande a été acceptée',
        'rejected' => 'La demande a été refusée',
        'role_changed' => 'Le rôle a été mis à jour',
        'office_assigned' => 'La fonction a été mise à jour',
        'muted' => 'Participation suspendue',
        'unmuted' => 'Participation rétablie',
        'banned' => 'Le membre a été banni de l’espace',
        'unbanned' => 'Le bannissement a été levé',
        'removed' => 'Le membre a été retiré de l’espace',
        'invitation_withdrawn' => 'L’invitation a été retirée',
    ],

    'errors' => [
        'owner_not_participant' => 'Le responsable doit être un enseignant ou un étudiant participant à la communauté de cet établissement.',
        'name_required' => 'Saisissez le nom de l’espace.',
        'not_participant' => 'Cette personne ne peut pas participer à cet espace.',
        'administrators_only' => 'Seule l’administration peut transférer la responsabilité d’un espace.',
        'owner_role' => 'Le rôle de responsable ne change que par un transfert effectué par l’administration.',
        'not_club' => 'Les fonctions n’existent que dans les clubs.',
        'not_pending' => 'Cette demande a déjà été traitée.',
        'not_active' => 'Cette personne n’est pas un membre actif de l’espace.',
        'self' => 'Vous ne pouvez pas effectuer cette action sur votre propre adhésion.',
        'protected_member' => 'Seuls le responsable ou l’administration peuvent effectuer cette action sur un coordinateur ou sur le responsable.',
        'already_member' => 'Cette personne est déjà membre de l’espace.',
        'banned_member' => 'Cette personne est bannie de l’espace ; levez d’abord le bannissement.',
    ],

    'form' => [
        'name' => 'Nom de l’espace',
        'access' => 'Qui peut rejoindre',
        'description' => 'Description',
        'rules' => 'Règles de l’espace',
        'rules_help' => 'Facultatif : quelques règles simples que les membres s’engagent à respecter.',
        'cover' => 'Image de couverture',
        'cover_help' => 'JPEG, PNG ou WebP. Taille maximale en Mo : :size.',
    ],

    'page' => [
        'tabs_label' => 'Sections de l’espace',
        'tabs' => [
            'posts' => 'Publications',
            'about' => 'À propos',
            'members' => 'Membres',
        ],
        'type_filter' => 'Type de publication',
        'all_types' => 'Toutes les publications',
        'invited_notice' => 'Vous êtes invité dans cet espace : acceptez l’invitation pour lire et partager des publications.',
        'locked' => [
            'heading' => 'Les publications sont réservées aux membres',
            'request' => 'Demandez à rejoindre cet espace ; une fois votre demande acceptée, vous pourrez lire et partager des publications.',
            'invite' => 'Cet espace est réservé à ses membres.',
        ],
    ],

    'about' => [
        'description' => 'À propos de l’espace',
        'no_description' => 'Pas encore de description.',
        'rules' => 'Règles de l’espace',
        'no_rules' => 'Pas de règles particulières : la charte de la communauté s’applique.',
        'team' => 'L’équipe',
        'owner' => 'Responsable',
        'no_owner' => 'Non désigné',
        'moderators' => 'Coordinateurs',
        'no_moderators' => 'Pas encore de coordinateur',
        'officers' => 'Bureau du club',
        'no_officers' => 'Aucune fonction attribuée pour le moment',
        'access' => 'Accès',
        'created' => 'Créé le',
        'separator' => ', ',
    ],

    'members' => [
        'sections' => [
            'active' => 'Membres : :count',
            'pending' => 'Demandes d’adhésion : :count',
            'invited' => 'Invitations en attente : :count',
            'banned' => 'Membres bannis : :count',
        ],
        'since' => [
            'pending' => 'Demande du :date',
            'invited' => 'Invitation du :date',
            'banned' => 'Banni le :date',
        ],
        'empty' => 'Aucun membre pour le moment.',
        'more' => 'Autres membres non affichés : :count',
        'load_more' => 'Afficher plus de membres',
    ],

    'notifications' => [
        'requested' => [
            'title' => ':name demande à rejoindre un espace',
            'body' => 'Une nouvelle demande d’adhésion attend dans l’espace « :space ».',
            'action' => 'Examiner les demandes',
        ],
        'approved' => [
            'title' => 'Bienvenue dans « :space »',
            'body' => 'Votre demande d’adhésion a été acceptée : vous pouvez désormais lire et partager des publications.',
            'action' => 'Ouvrir l’espace',
        ],
        'invited' => [
            'title' => ':name vous invite à rejoindre « :space »',
            'body' => 'Acceptez l’invitation pour participer à l’espace, ou déclinez-la.',
            'action' => 'Voir l’invitation',
        ],
    ],

];
