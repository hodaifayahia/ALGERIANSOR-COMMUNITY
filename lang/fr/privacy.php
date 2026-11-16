<?php

return [

    'heading' => 'Vos données personnelles',
    'subheading' => 'Consultez vos consentements, téléchargez une copie de vos données ou supprimez votre compte, conformément à la loi 18-07 relative à la protection des personnes physiques dans le traitement des données à caractère personnel.',

    'consents' => [
        'heading' => 'Vos consentements',
        'description' => 'Vous avez accepté ces documents lors de la création de votre compte.',
        'privacy_policy' => 'Politique de confidentialité',
        'terms' => 'Conditions d’utilisation',
        'version' => 'Version des documents',
        'not_recorded' => 'Non enregistré',
        'description_missing' => 'Aucun consentement n’a encore été enregistré pour votre compte. Lisez la politique de confidentialité et les conditions d’utilisation, puis acceptez-les ci-dessous.',
        'accept' => [
            'action' => 'Accepter les documents',
            'modal_heading' => 'Accepter la politique de confidentialité et les conditions d’utilisation',
            'modal_description' => 'Lisez les deux documents (ils s’ouvrent dans un nouvel onglet), puis confirmez que vous les acceptez. La date et la version sont enregistrées avec votre compte.',
            'privacy_label' => 'J’ai lu et j’accepte la :link.',
            'privacy_link' => 'politique de confidentialité',
            'terms_label' => 'J’ai lu et j’accepte les :link.',
            'terms_link' => 'conditions d’utilisation',
            'required' => 'Vous devez accepter ce document pour continuer.',
            'done' => 'Merci : votre consentement a été enregistré.',
        ],
        'newer_version' => [
            'heading' => 'Une version plus récente existe',
            'description' => 'La politique de confidentialité et les conditions d’utilisation ont été mises à jour depuis votre accord (version actuelle : :version).',
        ],
    ],

    'export' => [
        'heading' => 'Télécharger mes données',
        'description' => 'Obtenez dans un seul fichier une copie de tout ce que la plateforme conserve à votre sujet.',
        'action' => 'Télécharger mes données',
        'format' => 'Fichier JSON encodé en UTF-8.',
        'file_notice' => 'Copie de vos données personnelles détenues par la Plateforme de la Responsabilité Sociale Algérienne (loi 18-07). Conservez ce fichier en lieu sûr.',
        'includes' => [
            'account' => 'Votre compte : noms, adresse e-mail, langue et dates du compte',
            'profile' => 'Votre profil académique : faculté, département, niveau, identifiants, téléphone, présentation et compétences',
            'interests' => 'Les causes que vous avez choisies et les rôles qui vous sont attribués',
            'consents' => 'Vos consentements et leurs dates',
            'activity' => 'Le journal d’activité de votre compte, avec les motifs des décisions qui le concernent',
            'notifications' => 'Les notifications reçues : leurs dates, et le texte de celles qui concernent votre compte',
            'excluded' => 'Le fichier ne contient ni mot de passe, ni codes de sécurité, ni données d’autres membres',
        ],
    ],

    'delete' => [
        'heading' => 'Supprimer mon compte',
        'description' => 'La suppression devient définitive une fois le délai de restauration écoulé. Lisez ce qui va se passer avant de continuer.',
        'action' => 'Supprimer mon compte',
        'steps' => [
            'signed_out' => 'Vous êtes immédiatement déconnecté de tous vos appareils et les jetons d’accès de votre compte sont révoqués.',
            'hidden' => 'Votre compte et votre profil disparaissent de la plateforme, et vous ne pouvez plus vous connecter.',
            'erased' => 'Vos données, photo comprise, sont définitivement effacées après :days jours.',
            'restore' => 'Pendant ce délai, l’équipe du programme peut restaurer votre compte à votre demande.',
        ],
        'modal' => [
            'heading' => 'Supprimer votre compte ?',
            'description' => 'Vous serez immédiatement déconnecté et vos données seront définitivement effacées après :days jours. Pour confirmer, saisissez votre mot de passe et votre adresse e-mail.',
            'confirm' => 'Oui, supprimer mon compte',
            'password' => 'Mot de passe actuel',
            'confirmation' => 'Saisissez votre adresse e-mail (:email) pour confirmer',
            'confirmation_mismatch' => 'L’adresse saisie ne correspond pas à celle de votre compte.',
        ],
        'last_admin' => [
            'title' => 'Ce compte ne peut pas être supprimé pour le moment',
            'body' => 'Vous êtes le dernier administrateur actif de la plateforme. Désignez un autre administrateur avant de supprimer votre compte.',
        ],
        'done' => 'Votre compte a été supprimé. Merci d’avoir participé au programme Responsabilité sociale algérienne.',
    ],

    'rights' => [
        'heading' => 'Vos droits',
        'description' => 'La loi 18-07 vous garantit les droits suivants ; vous pouvez les exercer depuis cette page ou depuis votre profil.',
        'items' => [
            'access' => [
                'title' => 'Droit d’accès',
                'description' => 'Téléchargez à tout moment une copie complète de vos données.',
            ],
            'rectification' => [
                'title' => 'Droit de rectification',
                'description' => 'Corrigez ou mettez à jour vos données depuis votre profil.',
            ],
            'erasure' => [
                'title' => 'Droit à l’effacement',
                'description' => 'Supprimez votre compte : vos données sont effacées une fois le délai de restauration écoulé.',
            ],
            'objection' => [
                'title' => 'Droit d’opposition',
                'description' => 'Choisissez qui voit votre profil et ne partagez que ce que vous voulez.',
            ],
        ],
    ],

    'visibility' => [
        'heading' => 'Visibilité de votre profil',
        'no_profile' => 'Votre profil académique n’a pas encore été créé.',
        'change' => 'Modifier la visibilité',
    ],

];
