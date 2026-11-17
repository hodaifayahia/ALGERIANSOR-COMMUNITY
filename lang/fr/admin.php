<?php

return [

    /*
    | Shared words of the admin panel.
    */
    'common' => [
        'yes' => 'Oui',
        'no' => 'Non',
        'more_actions' => 'Autres actions',
        'copied' => 'Copié',
        'not_set' => 'Non renseigné',
        'not_applicable' => 'Sans objet',
        'none' => 'Aucun',
        'list_separator' => ', ',
    ],

    /*
    | Field labels shared by the translatable resources.
    */
    'fields' => [
        'name' => 'Nom',
        'translated' => ':field (:language)',
        'translation_missing' => 'Traduction pas encore ajoutée',
        'translations_help' => 'L’arabe est obligatoire. Le français et l’anglais sont facultatifs : l’arabe s’affiche à la place d’une traduction manquante.',
    ],

    'users' => [
        'navigation_badge_tooltip' => 'Comptes en attente d’approbation',
        'search_placeholder' => 'Rechercher par nom, e-mail ou numéro d’inscription',
        'activity_empty' => 'Aucune activité n’a encore été enregistrée pour ce compte.',

        'sections' => [
            'identity' => 'Identité',
            'identity_description' => 'Le nom tel qu’il apparaît sur la plateforme et sur les attestations, en arabe et en caractères latins.',
            'account' => 'Compte et accès',
            'university' => 'Rattachement universitaire',
            'university_description' => 'Statut du membre à l’université, faculté, département et informations de son profil public.',
            'causes' => 'Causes qui l’intéressent',
            'causes_description' => 'Jusqu’à :max causes peuvent être choisies.',
            'status' => 'Statut du compte',
            'security' => 'Connexion et consentements',
            'activity' => 'Journal d’activité',
        ],

        'fields' => [
            'primary_role' => 'Rôle principal',
            'primary_role_help' => 'Détermine l’espace du membre : administration, espace enseignant ou espace étudiant.',
            'own_role_help' => 'Vous ne pouvez pas modifier votre propre rôle.',
            'admin_role_help' => 'Seuls les administrateurs nationaux attribuent les rôles d’administrateur et la cellule média.',
            'partner_role_help' => 'Les comptes partenaires gardent ce rôle : il n’est attribué qu’à l’approbation d’une demande de partenariat.',
            'institution_help' => 'L’établissement auquel appartient le membre. Les administrateurs nationaux n’en ont pas.',
            'no_institution' => 'Aucun établissement (compte national)',
            'alumni_type_help' => 'Membre diplômé : ce type ne change que par les actions de diplomation.',
            'media_cell' => 'Membre de la cellule média et communication',
            'media_cell_help' => 'Rôle complémentaire qui donne accès au panneau d’administration pour gérer les contenus de la cellule.',
            'email_verified' => 'Adresse e-mail vérifiée',
            'email_verified_help' => 'Un membre n’accède à son espace qu’après avoir vérifié son adresse e-mail.',
            'password_help' => 'Laissez vide : le membre recevra un lien pour choisir lui-même son mot de passe.',
            'status_help' => 'Le statut se modifie avec les boutons Approuver, Refuser, Suspendre et Réactiver de la fiche du membre, afin que le motif soit enregistré et le membre informé.',
            'department_help' => 'Choisissez d’abord la faculté.',
            'phone_help' => 'Numéro de mobile algérien à dix chiffres commençant par 05, 06 ou 07.',
            'skills_help' => 'Jusqu’à :max compétences. Appuyez sur Entrée après chacune.',
            'causes' => 'Causes',
            'registered_at' => 'Inscrit le',
            'two_factor' => 'Double authentification',
            'no_role' => 'Aucun rôle',
            'never_signed_in' => 'Jamais connecté',
            'not_onboarded' => 'Configuration initiale non terminée',
            'no_causes' => 'Aucune cause choisie pour le moment.',
        ],

        'columns' => [
            'avatar_alt' => 'Photo de profil de :name',
            'verified' => 'E-mail',
            'verified_yes' => 'Adresse e-mail vérifiée',
            'verified_no' => 'Adresse e-mail non vérifiée',
            'two_factor' => '2FA',
            'two_factor_yes' => 'Double authentification activée',
            'two_factor_no' => 'Double authentification désactivée',
        ],

        'filters' => [
            'verified' => 'Vérification de l’e-mail',
            'verified_true' => 'Vérifiée',
            'verified_false' => 'Non vérifiée',
        ],

        'tabs' => [
            'all' => 'Tous',
            'pending' => 'En attente d’approbation',
            'teachers' => 'Enseignants',
            'students' => 'Étudiants',
            'staff' => 'Personnel',
            'alumni' => 'Diplômés',
            'suspended' => 'Comptes suspendus',
        ],

        'actions' => [
            'approve' => [
                'label' => 'Approuver',
                'modal_heading' => 'Approuver le compte de :name',
                'modal_description' => 'Le compte deviendra actif et son titulaire sera prévenu sur la plateforme et par e-mail.',
                'submit' => 'Approuver le compte',
                'success' => 'Compte approuvé.',
                'bulk_label' => 'Approuver la sélection',
                'bulk_modal_heading' => 'Approuver les comptes sélectionnés',
                'bulk_modal_description' => 'Les comptes sélectionnés encore en attente seront approuvés et leurs titulaires prévenus.',
                'bulk_success' => 'Comptes sélectionnés approuvés.',
                'bulk_partial' => ':success compte(s) approuvé(s) sur :total. Les autres ne sont pas en attente.',
                'bulk_none' => 'Aucun compte approuvé : aucun des comptes sélectionnés n’est en attente.',
            ],
            'reject' => [
                'label' => 'Refuser',
                'modal_heading' => 'Refuser la demande de :name',
                'modal_description' => 'Le demandeur ne pourra pas se connecter à la plateforme et recevra un message indiquant le motif.',
                'submit' => 'Refuser la demande',
                'reason' => 'Motif du refus',
                'reason_help' => 'Ce texte est envoyé au demandeur : rédigez-le de manière claire et courtoise.',
                'success' => 'Demande refusée.',
            ],
            'suspend' => [
                'label' => 'Suspendre le compte',
                'modal_heading' => 'Suspendre le compte de :name',
                'modal_description' => 'Le membre ne pourra plus se connecter à la plateforme tant que son compte n’aura pas été réactivé.',
                'submit' => 'Suspendre le compte',
                'reason' => 'Motif de la suspension',
                'reason_help' => 'Le motif est enregistré sur le compte et dans le journal d’activité.',
                'success' => 'Compte suspendu.',
                'bulk_label' => 'Suspendre la sélection',
                'bulk_modal_heading' => 'Suspendre les comptes sélectionnés',
                'bulk_modal_description' => 'Les comptes actifs sélectionnés seront suspendus, à l’exception du vôtre.',
                'bulk_success' => 'Comptes sélectionnés suspendus.',
                'bulk_partial' => ':success compte(s) suspendu(s) sur :total. Les autres sont inactifs ou il s’agit de votre compte.',
                'bulk_none' => 'Aucun compte suspendu : aucun des comptes sélectionnés ne peut l’être.',
            ],
            'reactivate' => [
                'label' => 'Réactiver',
                'modal_heading' => 'Réactiver le compte de :name',
                'modal_description' => 'Le membre pourra de nouveau se connecter à la plateforme.',
                'modal_description_rejected' => 'La demande est finalement approuvée : le compte devient actif et son titulaire est prévenu sur la plateforme et par e-mail.',
                'submit' => 'Réactiver',
                'note' => 'Remarque',
                'note_help' => 'Facultative, conservée uniquement dans le journal d’activité.',
                'success' => 'Compte réactivé.',
            ],
            'impersonate' => [
                'label' => 'Se connecter en tant que ce membre',
            ],
            'send_reset_link' => [
                'label' => 'Envoyer un lien de mot de passe',
                'modal_heading' => 'Envoyer un lien pour définir le mot de passe',
                'modal_description' => 'Un lien à durée limitée sera envoyé à :email pour choisir un nouveau mot de passe.',
                'submit' => 'Envoyer le lien',
                'success' => 'Lien envoyé.',
                'success_body' => 'Le lien a été envoyé à :email.',
                'failure' => 'Impossible d’envoyer le lien',
            ],
        ],

        'notifications' => [
            'created' => 'Compte créé.',
            'created_with_link' => 'Compte créé. Le membre a reçu un lien pour choisir son mot de passe.',
        ],

        'empty_state' => [
            'heading' => 'Aucun membre',
            'description' => 'Aucun membre ne correspond à cette recherche ou à ces filtres.',
        ],

        'validation' => [
            'name_ar_script' => 'Écrivez le nom complet en caractères arabes.',
            'name_latin_script' => 'Écrivez le nom complet en caractères latins.',
        ],
    ],

    'faculties' => [
        'sections' => [
            'details' => 'Informations de la faculté',
            'translations' => 'Nom et description',
        ],
        'fields' => [
            'code_help' => 'Code court, unique dans l’établissement, par exemple FSECG.',
            'institution_locked' => 'Une faculté qui a des départements ou des membres ne peut pas changer d’établissement.',
            'is_active_help' => 'Les facultés désactivées ne sont pas proposées à l’inscription.',
            'departments_count' => 'Départements',
        ],
        'delete_blocked' => 'Une faculté qui compte encore des départements ou des membres ne peut pas être supprimée.',
        'empty_state' => [
            'heading' => 'Aucune faculté',
            'description' => 'Ajoutez les facultés que les membres choisiront à l’inscription.',
        ],
    ],

    'departments' => [
        'sections' => [
            'details' => 'Informations du département',
            'translations' => 'Nom du département',
        ],
        'fields' => [
            'faculty_locked' => 'Un département qui a des membres ne peut pas changer de faculté.',
        ],
        'delete_blocked' => 'Un département qui compte encore des membres ne peut pas être supprimé.',
        'empty_state' => [
            'heading' => 'Aucun département',
            'description' => 'Ajoutez les départements que les membres choisiront à l’inscription.',
        ],
    ],

    'causes' => [
        'sections' => [
            'details' => 'Informations de la cause',
            'translations' => 'Nom et description',
        ],
        'fields' => [
            'sdg_number_help' => 'De 1 à 17 pour les objectifs de développement durable ; à laisser vide pour une cause locale.',
            'icon_help' => 'L’icône s’affiche à côté du nom de la cause.',
            'is_active_help' => 'Les causes désactivées ne sont pas proposées aux membres.',
            'sdg' => 'ODD',
            'sdg_badge' => 'ODD :number',
            'local_cause' => 'Cause locale',
            'shared' => 'Commune à tous les établissements',
            'institution_help' => 'Laissez vide pour partager la cause avec tous les établissements.',
        ],
        'validation' => [
            'sdg_shared' => 'Les objectifs de développement durable sont communs à tous les établissements : laissez l’établissement vide.',
            'foreign_members' => 'Des membres d’autres établissements ont choisi cette cause : elle ne peut pas devenir une cause de cet établissement. Créez plutôt une nouvelle cause locale.',
        ],
        'filters' => [
            'type' => 'Type de cause',
            'sdg_only' => 'Objectifs de développement durable',
            'local_only' => 'Causes locales',
            'scope' => 'Portée',
            'shared_only' => 'Causes communes',
            'institution_only' => 'Causes d’un établissement',
        ],
        'empty_state' => [
            'heading' => 'Aucune cause',
            'description' => 'Ajoutez les causes parmi lesquelles les membres choisissent leurs centres d’intérêt.',
        ],
    ],

    'roles' => [
        'navigation_label' => 'Rôles et permissions',
    ],

    'activities' => [
        'events' => [
            'other' => 'Événement',
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'restored' => 'Restauration',
            'approved' => 'Approbation',
            'rejected' => 'Refus',
            'suspended' => 'Suspension',
            'reactivated' => 'Réactivation',
            'access_updated' => 'Modification des accès',
            'impersonation_started' => 'Début de connexion en tant que',
            'impersonation_ended' => 'Fin de connexion en tant que',
            'permissions_granted' => 'Attribution de permissions',
            'permissions_revoked' => 'Retrait de permissions',
            'invitation_sent' => 'Invitation envoyée',
            'invitation_accepted' => 'Invitation acceptée',
            'withdrawn' => 'Retrait de la demande',
            'contact_anonymised' => 'Coordonnées anonymisées',
            'expired' => 'Expiration',
            'graduated' => 'Diplomation',
            'graduation_reverted' => 'Diplomation annulée',
            'institution_changed' => 'Changement d’établissement',
            'archived' => 'Archivage',
            'consent_withdrawn' => 'Retrait du consentement',
            'reordered' => 'Nouvel ordre',
            'exported' => 'Export',
            'hidden' => 'Masquage',
            'unhidden' => 'Fin du masquage',
            'auto_hidden' => 'Masquage automatique après signalements',
            'removed' => 'Suppression par la modération',
            'reports_dismissed' => 'Signalements classés sans suite',
            'reports_actioned' => 'Signalements traités',
            'hours_approved' => 'Heures de bénévolat validées',
            'hours_rejected' => 'Heures de bénévolat refusées',
            'member_banned' => 'Membre banni',
            'member_unbanned' => 'Bannissement levé',
            'member_muted' => 'Membre mis en sourdine',
            'role_changed' => 'Rôle modifié',
            'ownership_transferred' => 'Responsabilité de l’espace transférée',
        ],
        'fields' => [
            'date' => 'Date',
            'causer' => 'Auteur',
            'event' => 'Événement',
            'subject' => 'Élément concerné',
            'subject_type' => 'Type d’élément',
            'changes' => 'Champs modifiés',
            'log_name' => 'Journal',
            'reason' => 'Motif',
        ],
        'filters' => [
            'from' => 'Du',
            'until' => 'Au',
            'from_indicator' => 'Depuis le :date',
            'until_indicator' => 'Jusqu’au :date',
        ],
        'changes' => [
            'heading' => 'Modifications',
            'caption' => 'Valeurs avant et après pour chaque champ',
            'attribute' => 'Champ',
            'old' => 'Avant',
            'new' => 'Après',
            'none' => 'Aucune modification enregistrée pour cet événement.',
            'empty_value' => 'Vide',
        ],
        'deleted_subject' => 'Élément supprimé',
        'deleted_causer' => 'Membre supprimé',
        'system' => 'Système',
        'applicant' => 'Candidat',
        'empty_state' => [
            'heading' => 'Journal vide',
            'description' => 'Les créations, modifications, suppressions et décisions sur les comptes apparaîtront ici.',
        ],
    ],

    'widgets' => [
        'members_overview' => [
            'heading' => 'Membres',
            'description' => 'Les mini-courbes montrent l’évolution sur les douze derniers mois.',
            'members' => 'Membres actifs',
            'members_description' => 'Comptes inscrits au total : :count',
            'students' => 'Étudiants',
            'teachers' => 'Enseignants',
            'staff' => 'Personnel',
            'active_members_description' => 'Comptes actifs',
            'alumni' => 'Diplômés',
            'alumni_description' => 'Diplômés dont le compte est actif',
            'pending' => 'En attente d’approbation',
            'pending_description' => 'Attendent votre décision',
            'pending_none' => 'Aucune demande en attente',
            'new_this_month' => 'Inscriptions du mois',
            'new_this_month_description' => 'Depuis le début du mois',
        ],
        'members_by_faculty' => [
            'heading' => 'Membres par faculté',
            'description' => 'Membres actifs de chaque faculté, répartis selon leur statut.',
            'empty' => 'Aucun membre actif dans les facultés pour le moment',
        ],
        'registrations' => [
            'heading' => 'Inscriptions au fil du temps',
            'description' => 'Nombre de nouveaux comptes par mois.',
            'period' => ':months derniers mois',
            'total' => 'Toutes les inscriptions',
            'month' => 'Mois',
        ],
        'pending_approvals' => [
            'heading' => 'Demandes en attente d’approbation',
            'description' => 'Les plus anciennes d’abord. Approuvez ou refusez directement depuis cette liste.',
            'waiting_since' => 'En attente depuis',
            'open' => 'Ouvrir la fiche du membre',
            'empty_heading' => 'Aucune demande en attente',
            'empty_description' => 'Toutes les demandes d’adhésion ont été traitées.',
        ],
        'welcome' => [
            'heading' => 'Bienvenue, :name',
            'intro' => 'Voici votre espace dans le panneau d’administration de la plateforme.',
            'media_cell_intro' => 'En tant que membre de la cellule média et communication, vous gérerez ici les contenus de la cellule sur la plateforme.',
            'coming_heading' => 'Bientôt disponible',
            'coming_news' => 'Publication d’actualités et d’articles en trois langues.',
            'coming_albums' => 'Albums photo des événements et des initiatives.',
            'coming_newsletter' => 'Préparation de la lettre d’information mensuelle.',
            'account_hint' => 'D’ici là, tenez votre profil à jour et activez la double authentification pour protéger votre compte.',
            'profile' => 'Mon profil',
            'security' => 'Sécurité',
        ],
    ],

    'exports' => [
        'completed_title' => 'Export terminé',
        'completed_body' => 'L’export des :label est terminé. Lignes exportées : :count.',
        'failed_rows' => 'Lignes non exportées : :count.',
        'translated_column' => ':column (:language)',
        'columns' => [
            'uuid' => 'Identifiant public',
            'subject_uuid' => 'Identifiant public de l’élément concerné',
        ],
        'records' => [
            'users' => 'membres',
            'faculties' => 'facultés',
            'departments' => 'départements',
            'causes' => 'causes',
            'activities' => 'entrées du journal d’activité',
        ],
    ],

    'notifications' => [
        'greeting' => 'Bonjour :name,',
        'salutation' => 'L’équipe :app',
        'account_approved' => [
            'subject' => 'Votre compte :app a été approuvé',
            'title' => 'Votre compte a été approuvé',
            'body' => 'Vous pouvez désormais utiliser toutes les rubriques de votre espace.',
            'line' => 'Nous avons le plaisir de vous informer que l’équipe du programme a approuvé votre compte sur la plateforme.',
            'action' => 'Accéder à mon espace',
            'outro' => 'Nous vous souhaitons une expérience enrichissante au service de la communauté.',
        ],
        'account_rejected' => [
            'subject' => 'Votre demande d’adhésion à :app',
            'title' => 'Votre demande n’a pas été acceptée',
            'body' => 'L’équipe du programme n’a pas pu accepter votre demande d’adhésion à la plateforme.',
            'line' => 'Nous sommes au regret de vous informer que l’équipe du programme n’a pas pu accepter votre demande d’adhésion à la plateforme.',
            'reason' => 'Motif : :reason',
            'outro' => 'Pour toute question ou information complémentaire, n’hésitez pas à contacter l’équipe du programme.',
        ],
    ],

    'impersonation' => [
        'banner' => 'Vous naviguez sur la plateforme en tant que',
        'leave' => 'Revenir à mon compte',
    ],

];
