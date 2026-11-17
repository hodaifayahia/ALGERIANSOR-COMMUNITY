<?php

return [

    'name' => 'Plateforme de la Responsabilité Sociale Algérienne',
    'short_name' => 'ASR',
    'tagline' => 'Apprendre, vivre, prouver',
    'program' => 'Programme de la Responsabilité Sociale Algérienne',
    'university' => 'Université de Ghardaïa',
    'community' => 'ALGERIANSOR COMMUNITY',
    'partnership' => 'En partenariat entre l’Université de Ghardaïa et ALGERIANSOR COMMUNITY',

    /*
    | Labels of the permissions in the role editor (Filament Shield localization key).
    | Keys are permission names in snake case: "Approve:User" → approve_user.
    */
    'permission_labels' => [
        'view' => 'Voir le détail',
        'view_any' => 'Voir la liste',
        'create' => 'Créer',
        'update' => 'Modifier',
        'delete' => 'Supprimer',
        'restore' => 'Restaurer',
        'force_delete' => 'Supprimer définitivement',
        'delete_any' => 'Suppression groupée',
        'restore_any' => 'Restauration groupée',
        'force_delete_any' => 'Suppression définitive groupée',
        'reorder' => 'Réordonner',
        'replicate' => 'Dupliquer',
        'approve_user' => 'Approuver les comptes en attente',
        'impersonate_user' => 'Se connecter en tant qu’un membre (assistance)',
        'access_admin_panel' => 'Accéder au panneau d’administration',
        'graduate_user' => 'Enregistrer l’obtention du diplôme (diplômés)',
        'access_all_institutions' => 'Tous les établissements (portée nationale)',
        'approve_partner_application' => 'Approuver ou refuser les demandes de partenariat',
        'view_manage_general_settings' => 'Paramètres généraux',
        'view_manage_branding_settings' => 'Identité visuelle',
        'view_manage_registration_settings' => 'Inscriptions',
        'view_manage_feature_settings' => 'Activation des modules',
        'view_manage_company_profile_settings' => 'Profil de l’entreprise',
        'view_manage_public_site_settings' => 'Réglages du site public',
        'view_conversion_funnel' => 'Rapport du parcours de conversion',
        'view_insights' => 'Indicateurs du tableau de bord d’administration',
        'view_reports' => 'Rapports et exports',
        'approve_testimonial' => 'Approuver ou refuser les témoignages',
        'view_consent_testimonial' => 'Voir et télécharger les documents de consentement des témoignages',
        'export_newsletter_subscriber' => 'Exporter la liste des abonnés à la newsletter',
        'resolve_content_report' => 'Traiter les signalements de la communauté',
        'moderate_post' => 'Modérer les publications et commentaires de la communauté',
        'view_manage_community_settings' => 'Paramètres de la communauté',
        'view_manage_messaging_settings' => 'Paramètres de la messagerie',
        'view_manage_project_settings' => 'Paramètres des projets',
        'view_any_talent_profile' => 'Parcourir l’annuaire des talents',
        'update_talent_profile' => 'Masquer ou afficher les profils de talents',
        'send_newsletter_issue' => 'Envoyer les newsletters',
        'award_badge' => 'Attribuer et retirer des badges manuellement',
        'revoke_certificate' => 'Révoquer des certificats',
    ],

    /*
    | Messages shown when the panel access checks redirect a member.
    */
    'access' => [
        'suspended' => 'Votre compte est suspendu : vous ne pouvez pas accéder à la plateforme pour le moment. Pour toute question, contactez l’administration du programme.',
        'rejected' => 'Votre demande d’inscription à la plateforme n’a pas été approuvée. Pour toute question, contactez l’administration du programme.',
        'unavailable' => 'Ce compte n’est plus disponible. Si vous pensez qu’il s’agit d’une erreur, contactez l’administration du programme.',
        'wrong_panel' => 'Cet espace n’est pas accessible avec votre compte : nous vous avons ramené à votre espace.',
        'two_factor_required' => 'Les administrateurs doivent activer la double authentification avant d’utiliser le panneau d’administration.',
        'onboarding_required' => 'Terminez d’abord la configuration de votre compte pour accéder au reste de la plateforme.',
        'no_institution' => 'Votre compte n’est rattaché à aucun établissement : contactez l’administration du programme.',
        'organization_inactive' => 'L’organisation partenaire liée à votre compte n’est pas active pour le moment. Pour toute question, contactez l’administration de la plateforme.',
        'institution_locked' => 'Cette faculté a des départements ou des membres : elle ne peut pas changer d’établissement.',
        'department_institution_locked' => 'Un département ne peut pas changer d’établissement. Créez-le plutôt dans cet établissement.',
        'department_faculty_locked' => 'Ce département a des membres : il ne peut pas changer de faculté.',
        'invitation_invalid' => 'Ce lien d’invitation n’est plus valable (déjà utilisé, expiré ou remplacé par un nouveau). Demandez une nouvelle invitation à l’administration de la plateforme, ou utilisez « Mot de passe oublié » si votre mot de passe est déjà défini.',
        'other_institution' => 'Cette action concerne un autre établissement que le vôtre.',
    ],

    /*
    | Shield's role editor: the system roles (App\Enums\Role) keep their name and guard.
    */
    'roles' => [
        'system_role_locked' => 'Ce rôle est un rôle système : son nom et son nom de guard ne peuvent pas être modifiés.',
    ],

];
