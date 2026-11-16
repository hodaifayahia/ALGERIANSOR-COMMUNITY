<?php

/*
| Partner portal (ADR-044): partner organisations and applications in the admin panel, the review e-mails,
| the single-use invitation and the partner panel. Platform mechanics only (contract §7.7): no claim about the
| company, no number, no date and no promise.
*/

return [

    'common' => [
        'not_set' => 'Non renseigné',
        'no_logo' => 'Pas encore de logo',
        'more_actions' => 'Autres actions',
    ],

    'errors' => [
        'refused_title' => 'Action impossible',
        'not_pending' => 'Cette demande n’est plus en attente : elle a déjà été tranchée, retirée ou supprimée.',
        'email_taken' => 'L’adresse e-mail du contact est déjà utilisée par un autre compte de la plateforme : le compte partenaire ne peut pas être créé avec elle. Corrigez l’adresse dans la demande ou contactez le titulaire du compte avant d’accepter la demande.',
        'reason_required' => 'Le motif du refus est obligatoire.',
        'invitation_not_resendable' => 'Impossible de renvoyer l’invitation : la demande doit être acceptée et le compte partenaire actif, sans aucune connexion à ce jour.',
    ],

    'organizations' => [
        'sections' => [
            'classification' => 'Classement et publication',
            'translations' => 'Nom et description',
            'translations_help' => 'Le nom en arabe est obligatoire ; le français et l’anglais sont facultatifs (le texte arabe s’affiche à défaut de traduction).',
            'contact' => 'Coordonnées',
            'social' => 'Réseaux sociaux',
            'social_help' => 'Des liens sécurisés commençant par https, un lien par réseau.',
            'logo' => 'Logo',
        ],
        'fields' => [
            'name' => 'Nom de l’organisation',
            'no_tier' => 'Sans catégorie d’affichage',
            'tier_help' => 'Facultative, la catégorie d’affichage place l’organisation dans la liste des partenaires lorsqu’elle est publiée sur le site public.',
            'is_active_help' => 'Tant que l’organisation est inactive, son compte partenaire ne peut pas accéder à son espace.',
            'is_public_help' => 'L’organisation n’apparaît sur le site public que si elle est active et que cette option est cochée.',
            'email' => 'E-mail de l’organisation',
            'email_help' => 'Une adresse générique de contact, pas une adresse personnelle.',
            'phone_help' => 'Les numéros internationaux et les lignes fixes sont acceptés.',
            'logo_help' => 'Image JPEG, PNG ou WebP, taille maximale en Mo : :size. L’original est conservé dans un espace privé ; seule une copie réencodée est publiée.',
            'members_count' => 'Comptes',
        ],
        'social' => [
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'linkedin' => 'LinkedIn',
            'x' => 'X',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
        ],
        'validation' => [
            'https' => 'Le lien doit commencer par https.',
        ],
        'delete_description' => 'L’organisation est placée dans la corbeille et son compte partenaire perd l’accès à son espace jusqu’à sa restauration.',
        'force_delete_description' => 'L’organisation et son logo sont supprimés définitivement ; le compte partenaire reste sans organisation. Cette action est irréversible.',
        'empty_state' => [
            'heading' => 'Aucune organisation partenaire pour l’instant',
            'description' => 'Une organisation partenaire est créée lorsqu’une demande de partenariat est acceptée ; elle peut aussi être ajoutée à la main.',
        ],
        'members' => [
            'title' => 'Comptes partenaires',
            'role' => 'Rôle dans l’organisation',
            'never_signed_in' => 'Jamais connecté',
            'empty_heading' => 'Aucun compte n’est lié à cette organisation',
            'empty_description' => 'Le compte partenaire est créé lorsque la demande de partenariat est acceptée.',
        ],
    ],

    'applications' => [
        'navigation_badge' => 'Demandes de partenariat en attente',
        'search_placeholder' => 'Rechercher par organisation, nom ou e-mail du contact',
        'tabs' => [
            'pending' => 'En attente',
            'approved' => 'Acceptées',
            'rejected' => 'Refusées',
            'all' => 'Toutes',
        ],
        'sections' => [
            'organization' => 'Organisation',
            'contact' => 'Personne de contact',
            'review' => 'Examen de la demande',
            'consent' => 'Consentement',
            'request' => 'Demande',
        ],
        'fields' => [
            'submitted_at' => 'Envoyée le',
            'partner_account' => 'Compte partenaire',
            'locale' => 'Langue de la demande',
            'no_message' => 'Aucun message',
            'account_never_signed_in' => ':email, jamais connecté',
            'account_accepted_never_signed_in' => ':email, invitation acceptée, jamais connecté',
            'account_last_sign_in' => ':email, dernière connexion : :date',
        ],
        'validation' => [
            'arabic_name' => 'Écrivez le nom en caractères arabes.',
            'email_pending' => 'Une autre demande en attente utilise déjà cette adresse e-mail.',
        ],
        'actions' => [
            'approve' => [
                'label' => 'Accepter',
                'modal_heading' => 'Accepter la demande de partenariat : :organization',
                'modal_description' => 'L’acceptation crée l’organisation partenaire et un compte partenaire sans mot de passe ; le contact reçoit un lien d’invitation à usage unique pour confirmer son adresse et choisir son mot de passe.',
                'name' => 'Nom de l’organisation (:language)',
                'submit' => 'Accepter et envoyer l’invitation',
                'success' => 'Demande acceptée, invitation envoyée au contact.',
            ],
            'reject' => [
                'label' => 'Refuser',
                'modal_heading' => 'Refuser la demande de partenariat : :organization',
                'modal_description' => 'Le motif est envoyé au contact par e-mail ; la demande est ensuite effacée à la fin de sa durée de conservation.',
                'reason' => 'Motif du refus',
                'reason_help' => 'Le demandeur lit ce texte tel quel : rédigez-le de façon claire et courtoise.',
                'submit' => 'Refuser la demande',
                'success' => 'Demande refusée, motif communiqué au contact.',
            ],
            'resend' => [
                'label' => 'Renvoyer l’invitation',
                'modal_heading' => 'Renvoyer le lien d’invitation',
                'modal_description' => 'Un nouveau lien d’invitation sera envoyé à :email ; tous les liens envoyés auparavant cesseront de fonctionner.',
                'submit' => 'Envoyer un nouveau lien',
                'success' => 'Nouveau lien d’invitation envoyé.',
            ],
        ],
        'empty_state' => [
            'heading' => 'Aucune demande de partenariat ici',
            'description' => 'Les demandes arrivent par le formulaire « Devenir partenaire » du site public.',
        ],
    ],

    'widgets' => [
        'pending' => [
            'heading' => 'Demandes de partenariat en attente',
            'description' => 'Les demandes qui attendent une décision, les plus anciennes d’abord.',
            'waiting_since' => 'En attente depuis',
            'open' => 'Ouvrir la demande',
            'empty_heading' => 'Aucune demande de partenariat en attente',
            'empty_description' => 'Les nouvelles demandes du formulaire « Devenir partenaire » apparaîtront ici.',
        ],
    ],

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'salutation' => 'L’équipe :app',
        'approved' => [
            'subject' => 'Votre demande de partenariat sur :app est acceptée',
            'line' => 'Les administrateurs de la plateforme ont examiné et accepté la demande de partenariat déposée au nom de « :organization ».',
            'account' => 'Un compte partenaire a été créé pour vous avec cette adresse e-mail. Ouvrez le lien ci-dessous pour confirmer votre adresse et choisir votre mot de passe, puis connectez-vous à l’espace partenaire pour compléter la fiche de votre organisation.',
            'action' => 'Activer mon compte partenaire',
            'expiry' => 'Ce lien est valable pour une durée limitée (nombre de jours : :days).',
            'single_use' => 'Le lien ne fonctionne qu’une seule fois. S’il a expiré, demandez une nouvelle invitation à l’administration de la plateforme, ou utilisez « Mot de passe oublié » si vous avez déjà choisi votre mot de passe.',
        ],
        'rejected' => [
            'subject' => 'Votre demande de partenariat sur :app',
            'line' => 'Les administrateurs de la plateforme ont examiné la demande de partenariat déposée au nom de « :organization » et n’ont pas pu l’accepter.',
            'reason' => 'Motif : :reason',
            'retention' => 'Les données de votre demande seront effacées définitivement à la fin de la durée de conservation (nombre de jours à compter de la décision : :days).',
        ],
    ],

    'dashboard' => [
        'title' => 'Bienvenue, :organization',
        'subheading' => 'L’espace de votre organisation partenaire sur la plateforme.',
        'welcome' => [
            'heading' => 'Votre organisation sur la plateforme',
            'description' => 'Ce que les administrateurs de la plateforme décident pour la visibilité de votre organisation.',
            'logo_alt' => 'Logo de :organization',
            'public_listing' => 'Visibilité sur le site public',
            'public_yes' => 'Votre organisation figure dans la liste des partenaires du site public.',
            'public_no' => 'Votre organisation n’apparaît pas sur le site public pour l’instant ; les administrateurs de la plateforme en décident.',
            'edit' => 'Modifier la fiche de l’organisation',
        ],
        'completeness' => [
            'heading' => 'Complétude de la fiche',
            'description' => 'Une fiche complète présente plus clairement votre organisation lorsqu’elle est publiée.',
            'ring_label' => 'Taux de complétude de la fiche de l’organisation',
            'ring_caption' => ':done sur :total',
            'complete' => 'Compléter',
            'status' => [
                'done' => 'fait',
                'pending' => 'à faire',
                'optional' => 'Facultatif',
            ],
            'items' => [
                'logo' => [
                    'label' => 'Logo',
                    'description' => 'Une image JPEG, PNG ou WebP.',
                ],
                'description' => [
                    'label' => 'Description en arabe',
                    'description' => 'Un court paragraphe qui présente l’activité de l’organisation.',
                ],
                'website' => [
                    'label' => 'Site web',
                    'description' => 'L’adresse du site officiel de l’organisation.',
                ],
                'email' => [
                    'label' => 'E-mail de l’organisation',
                    'description' => 'Une adresse générique de contact.',
                ],
            ],
        ],
        'coming_next' => [
            'heading' => 'Bientôt dans l’espace partenaire',
            'description' => 'Des fonctionnalités que la plateforme ajoutera pour les partenaires dans une version ultérieure.',
            'badge' => 'Version ultérieure',
            'items' => [
                'opportunities' => [
                    'title' => 'Publier des offres',
                    'description' => 'Publier des offres de stage, de bénévolat et d’emploi pour les membres de la plateforme.',
                ],
                'volunteering' => [
                    'title' => 'Confirmer les heures de bénévolat',
                    'description' => 'Confirmer les heures que les bénévoles passent avec votre organisation.',
                ],
                'events' => [
                    'title' => 'Parrainer des événements',
                    'description' => 'Soutenir les événements et les défis organisés sur la plateforme.',
                ],
                'impact' => [
                    'title' => 'Rapport d’impact',
                    'description' => 'Suivre le bilan des contributions de votre organisation sur la plateforme.',
                ],
            ],
        ],
    ],

    'profile' => [
        'navigation' => 'Fiche de l’organisation',
        'title' => 'Fiche de l’organisation',
        'subheading' => 'Les informations qui présentent votre organisation sur la plateforme.',
        'save' => 'Enregistrer les modifications',
        'saved' => 'Fiche de l’organisation enregistrée.',
        'sections' => [
            'status' => 'Ce que décident les administrateurs de la plateforme',
            'status_help' => 'Ces informations ne se modifient pas ici ; contactez l’administration de la plateforme pour les changer.',
            'logo_help' => 'Le fichier original est conservé dans un espace privé ; seule une copie réencodée est publiée.',
        ],
    ],

];
