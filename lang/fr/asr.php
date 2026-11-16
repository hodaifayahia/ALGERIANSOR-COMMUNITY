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
        'view_manage_general_settings' => 'Paramètres généraux',
        'view_manage_branding_settings' => 'Identité visuelle',
        'view_manage_homepage_settings' => 'Page d’accueil',
        'view_manage_registration_settings' => 'Inscriptions',
        'view_manage_feature_settings' => 'Activation des modules',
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
    ],

    /*
    | Shield's role editor: the system roles (App\Enums\Role) keep their name and guard.
    */
    'roles' => [
        'system_role_locked' => 'Ce rôle est un rôle système : son nom et son nom de guard ne peuvent pas être modifiés.',
    ],

];
