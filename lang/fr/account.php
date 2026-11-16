<?php

/*
|--------------------------------------------------------------------------
| Accounts: sign-in, registration, e-mails and the security page
|--------------------------------------------------------------------------
|
| Server-side strings of the authentication module (B2). The Inertia pages
| keep their own strings in resources/js/i18n/locales/{ar,fr,en}.json.
|
*/

return [

    'login' => [
        'suspended' => 'Votre compte est suspendu : vous ne pouvez pas vous connecter pour le moment. Pour toute question, contactez l’équipe du programme.',
        'rejected' => 'Votre demande d’inscription n’a pas été acceptée : vous ne pouvez pas vous connecter. Pour toute question, contactez l’équipe du programme.',
        'unavailable' => 'Ce compte n’est plus disponible. Si vous pensez qu’il s’agit d’une erreur, contactez l’équipe du programme.',
    ],

    'throttle' => [
        'login' => 'Trop de tentatives de connexion. Réessayez dans :seconds secondes.',
        'two_factor' => 'Trop de tentatives de vérification. Réessayez dans :seconds secondes.',
        'registration' => 'Trop d’inscriptions depuis cette connexion. Réessayez dans :seconds secondes.',
        'password_reset' => 'Trop de demandes de réinitialisation. Réessayez dans :seconds secondes.',
        'password_confirmation' => 'Trop de tentatives de confirmation du mot de passe. Réessayez dans :seconds secondes.',
    ],

    'register' => [
        'closed' => 'Les inscriptions sont fermées pour le moment. Suivez les annonces du programme pour connaître leur réouverture.',

        'fields' => [
            'name_ar' => 'nom complet en arabe',
            'name' => 'nom complet en caractères latins',
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
            'password_confirmation' => 'confirmation du mot de passe',
            'institution_id' => 'université',
            'member_type' => 'statut à l’université',
            'faculty_id' => 'faculté',
            'department_id' => 'département',
            'level' => 'niveau d’études',
            'student_id' => 'numéro d’inscription',
            'employee_id' => 'matricule',
            'phone' => 'numéro de téléphone',
            'causes' => 'causes qui vous tiennent à cœur',
            'cause' => 'cause',
            'skills' => 'compétences',
            'skill' => 'compétence',
            'privacy_consent' => 'acceptation de la politique de confidentialité',
            'terms' => 'acceptation des conditions d’utilisation',
        ],

        'validation' => [
            'name_ar_script' => 'Écrivez votre nom complet en caractères arabes.',
            'name_latin_script' => 'Écrivez votre nom complet en caractères latins, tel qu’il figure sur vos documents officiels.',
            'email_domain' => 'L’inscription à :institution est réservée à ses adresses universitaires (:domains).',
            'email_taken' => 'Un compte existe déjà avec cette adresse. Connectez-vous ou réinitialisez votre mot de passe.',
            'institution_required' => 'Choisissez votre université.',
            'institution_unavailable' => 'Choisissez l’une des universités qui acceptent actuellement les inscriptions.',
            'faculty_unavailable' => 'Choisissez une faculté de l’université sélectionnée.',
            'department_mismatch' => 'Choisissez un département de la faculté sélectionnée.',
            'level_required' => 'Choisissez votre niveau d’études.',
            'student_id_required' => 'Le numéro d’inscription est obligatoire pour les étudiants.',
            'student_id_format' => 'Numéro d’inscription invalide : utilisez uniquement des chiffres et des lettres latines.',
            'student_id_taken' => 'Ce numéro d’inscription est déjà utilisé par un autre compte.',
            'employee_id_format' => 'Matricule invalide : utilisez uniquement des chiffres et des lettres latines.',
            'employee_id_taken' => 'Ce matricule est déjà utilisé par un autre compte.',
            'phone_format' => 'Saisissez un numéro de mobile algérien valide, par exemple 0661234567.',
            'causes_max' => 'Vous pouvez choisir au plus :max causes.',
            'skills_max' => 'Vous pouvez ajouter au plus :max compétences.',
            'privacy_consent_required' => 'Vous devez accepter la politique de confidentialité pour créer votre compte.',
            'terms_required' => 'Vous devez accepter les conditions d’utilisation pour créer votre compte.',
        ],
    ],

    'verify' => [
        'verified' => 'Votre adresse e-mail est confirmée.',
    ],

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'salutation' => 'Bien cordialement, l’équipe :site',
        'footer' => 'Vous recevez ce message car votre adresse e-mail est inscrite sur :site.',
        'rights' => 'Tous droits réservés.',

        'verify' => [
            'subject' => 'Confirmez votre adresse e-mail sur :site',
            'intro' => 'Merci d’avoir rejoint la Plateforme de la Responsabilité Sociale Algérienne. Pour activer votre compte, confirmez que cette adresse vous appartient.',
            'action' => 'Confirmer mon adresse e-mail',
            'expiry' => 'Ce lien expire dans :count minutes.',
            'ignore' => 'Si vous n’avez pas créé de compte sur la plateforme, ignorez ce message.',
        ],

        'email_change' => [
            'subject' => 'Confirmez votre nouvelle adresse e-mail sur :site',
            'greeting' => 'Bonjour,',
            'intro' => 'Vous avez demandé à utiliser cette adresse pour votre compte sur la plateforme. Confirmez-la pour terminer le changement : d’ici là, votre compte garde son adresse actuelle.',
            'action' => 'Confirmer ma nouvelle adresse e-mail',
            'ignore' => 'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message : rien ne sera modifié.',
        ],

        'reset' => [
            'subject' => 'Réinitialisation de votre mot de passe sur :site',
            'intro' => 'Nous avons reçu une demande de réinitialisation du mot de passe de votre compte.',
            'action' => 'Choisir un nouveau mot de passe',
            'expiry' => 'Ce lien expire dans :count minutes.',
            'ignore' => 'Si vous n’êtes pas à l’origine de cette demande, aucune action n’est nécessaire : votre mot de passe actuel reste inchangé.',
        ],

        'new_member' => [
            'subject' => 'Nouvelle demande d’inscription à valider : :name',
            'intro' => ':name (:email) s’est inscrit(e) sur la plateforme en tant que « :member_type » et attend votre validation.',
            'institution' => 'Université : :institution',
            'faculty' => 'Faculté : :faculty',
            'department' => 'Département : :department',
            'action' => 'Examiner la demande',
            'outro' => 'Le titulaire du compte ne pourra pas utiliser son espace avant la validation de sa demande.',
        ],
    ],

    'notifications' => [
        'new_member' => [
            'title' => 'Nouvelle demande d’inscription à valider',
            'body' => ':name (« :member_type », :institution) attend la validation de son compte.',
            'action' => 'Examiner',
        ],
    ],

    'security' => [
        'subheading' => 'Protégez votre compte avec une étape de vérification supplémentaire à la connexion.',

        'two_factor' => [
            'heading' => 'Vérification en deux étapes',
            'description' => 'Une fois activée, chaque connexion vous demandera, en plus du mot de passe, un code à six chiffres affiché par une application d’authentification sur votre téléphone.',
            'apps' => 'Applications conseillées : Google Authenticator, Microsoft Authenticator, Aegis ou 2FAS.',

            'status' => [
                'label' => 'Statut',
                'enabled' => 'Activée',
                'pending' => 'En attente de confirmation',
                'disabled' => 'Désactivée',
            ],

            'state' => [
                'enabled' => 'La vérification en deux étapes est activée sur votre compte.',
                'pending' => 'Scannez le QR code avec votre application d’authentification, puis confirmez l’activation avec le code affiché.',
                'disabled' => 'La vérification en deux étapes n’est pas encore activée sur votre compte.',
            ],

            'required' => [
                'badge' => 'Obligatoire pour les administrateurs',
                'heading' => 'La vérification en deux étapes est obligatoire pour les comptes administrateurs.',
                'description' => 'Les comptes administrateurs disposent de droits étendus sur les données des membres : le panneau d’administration reste inaccessible tant que la vérification en deux étapes n’est pas activée et confirmée.',
            ],

            'recommended' => 'La vérification en deux étapes est facultative pour votre compte, mais vivement recommandée.',

            'setup' => [
                'heading' => 'Configurer l’application d’authentification',
                'step_scan' => 'Scannez ce QR code avec l’application d’authentification de votre téléphone.',
                'step_key' => 'Si le scan est impossible, saisissez la clé de configuration manuellement dans l’application.',
                'step_confirm' => 'Saisissez le code à six chiffres affiché par l’application pour confirmer la configuration.',
                'qr_label' => 'QR code de configuration de la vérification en deux étapes',
                'key_label' => 'Clé de configuration',
            ],

            'recovery' => [
                'heading' => 'Codes de récupération',
                'description' => 'Si vous perdez votre téléphone, connectez-vous avec l’un de ces codes. Chaque code ne sert qu’une fois.',
                'warning' => 'Conservez ces codes en lieu sûr, par exemple dans un gestionnaire de mots de passe. Ils ne seront affichés de nouveau qu’après saisie de votre mot de passe.',
                'hidden' => 'Vos codes de récupération sont masqués pour protéger votre compte. Affichez-les au besoin après avoir saisi votre mot de passe.',
                'list_label' => 'Liste des codes de récupération',
            ],

            'copy' => 'Copier',
            'copied' => 'Copié',
            'copy_key' => 'Copier la clé',
            'copy_codes' => 'Copier les codes',

            'actions' => [
                'enable' => 'Activer la vérification en deux étapes',
                'confirm' => 'Confirmer l’activation',
                'cancel' => 'Annuler la configuration',
                'disable' => 'Désactiver la vérification en deux étapes',
                'show_codes' => 'Afficher les codes de récupération',
                'regenerate' => 'Générer de nouveaux codes',
                'hide_codes' => 'J’ai enregistré les codes',
            ],

            'modals' => [
                'enable' => [
                    'heading' => 'Activer la vérification en deux étapes',
                    'description' => 'Saisissez votre mot de passe actuel pour continuer.',
                ],
                'confirm' => [
                    'heading' => 'Confirmer la vérification en deux étapes',
                    'description' => 'Saisissez le code à six chiffres affiché en ce moment par votre application d’authentification.',
                ],
                'cancel' => [
                    'heading' => 'Annuler la configuration de la vérification en deux étapes ?',
                    'description' => 'La clé de configuration actuelle sera supprimée : pour activer la vérification plus tard, il faudra scanner un nouveau QR code.',
                ],
                'disable' => [
                    'heading' => 'Désactiver la vérification en deux étapes ?',
                    'description' => 'Votre compte ne sera plus protégé que par votre mot de passe. Saisissez votre mot de passe actuel pour confirmer.',
                    'required_warning' => 'Ce compte est un compte administrateur : vous devrez réactiver la vérification en deux étapes avant de revenir au panneau d’administration.',
                ],
                'show_codes' => [
                    'heading' => 'Afficher les codes de récupération',
                    'description' => 'Saisissez votre mot de passe actuel pour afficher vos codes de récupération.',
                ],
                'regenerate' => [
                    'heading' => 'Générer de nouveaux codes de récupération ?',
                    'description' => 'Les anciens codes cesseront immédiatement de fonctionner. Saisissez votre mot de passe actuel pour confirmer.',
                ],
            ],

            'fields' => [
                'password' => 'Mot de passe actuel',
                'code' => 'Code de vérification',
            ],

            'invalid_code' => 'Code de vérification incorrect ou expiré. Saisissez le code actuellement affiché par l’application.',

            'notifications' => [
                'enabled' => 'Scannez le QR code avec votre application d’authentification, puis confirmez l’activation.',
                'confirmed' => 'La vérification en deux étapes est activée sur votre compte.',
                'cancelled' => 'La configuration de la vérification en deux étapes a été annulée.',
                'disabled' => 'La vérification en deux étapes a été désactivée.',
                'regenerated' => 'De nouveaux codes de récupération ont été générés.',
            ],
        ],
    ],

];
