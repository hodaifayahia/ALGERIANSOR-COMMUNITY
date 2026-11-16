<?php

/*
| Établissements (contrat de la phase 2, §7.1) : la ressource d’administration, le sélecteur d’établissement
| des administrateurs nationaux et le widget de synthèse par établissement. Les libellés de champs partagés
| avec d’autres écrans se trouvent dans models.attributes.
*/

return [

    'sections' => [
        'identity' => 'Identification et visibilité',
        'translations' => 'Nom et ville',
        'presentation' => 'Site web et logo',
        'registration' => 'Règles d’inscription',
    ],

    'fields' => [
        'name' => 'Nom',
        'translations_help' => 'L’arabe est obligatoire. Le français et l’anglais sont facultatifs ; le texte arabe s’affiche partout où une traduction manque.',
        'national_only' => 'Seuls les administrateurs nationaux peuvent modifier ces réglages.',
        'code_help' => 'Code court et unique en majuscules, par exemple UGHARDAIA.',
        'sort_order_help' => 'Position de l’établissement dans les listes.',
        'is_active_help' => 'Un établissement inactif n’accepte plus de nouvelles inscriptions et n’apparaît plus dans les listes publiques. Ses membres peuvent toujours se connecter.',
        'website_help' => 'Adresse complète, commençant par https://.',
        'logo_help' => 'Image JPEG, PNG ou WebP de :size Mo au maximum. Tant qu’aucun logo n’est ajouté, le nom s’affiche à sa place.',
        'no_logo' => 'Pas encore de logo : le nom s’affiche à sa place.',
        'email_domains_help' => 'Domaines des adresses e-mail de l’établissement, sans @ (par exemple univ-ghardaia.dz). Un domaine n’appartient qu’à un seul établissement. Appuyez sur Entrée après chaque domaine.',
        'email_domains_placeholder' => 'Ajouter un domaine',
        'restrict_email_domains_help' => 'Une fois activé, seules les adresses des domaines ci-dessus peuvent s’inscrire dans cet établissement.',
        'registration_open_help' => 'Une fois désactivé, plus personne ne peut s’inscrire dans cet établissement.',
        'teachers_require_approval_help' => 'Les nouveaux comptes d’enseignants attendent l’approbation d’un administrateur avant de pouvoir se connecter.',
        'staff_require_approval_help' => 'Les nouveaux comptes du personnel attendent l’approbation d’un administrateur avant de pouvoir se connecter.',
        'primary' => 'Établissement principal',
        'not_set' => 'Non renseigné',
    ],

    'validation' => [
        'code_format' => 'Le code ne peut contenir que des lettres latines, des chiffres, des tirets et des tirets bas.',
        'code_taken' => 'Un autre établissement utilise déjà ce code.',
        'email_domain_format' => '« :domain » n’est pas un domaine valide. Saisissez un domaine seul, par exemple univ-ghardaia.dz, sans @, espace ni caractère générique.',
        'email_domain_taken' => 'Le domaine :domain appartient déjà à :institution.',
        'email_domains_required' => 'Ajoutez au moins un domaine, ou désactivez la restriction de l’inscription aux domaines.',
    ],

    'table' => [
        'logo_alt' => 'Logo de :name',
    ],

    'delete' => [
        'primary' => 'L’établissement principal ne peut pas être supprimé.',
        'dependents' => 'Un établissement qui compte encore des facultés, des membres ou des causes locales ne peut pas être supprimé.',
    ],

    'empty_state' => [
        'heading' => 'Aucun établissement',
        'description' => 'Ajoutez les universités dont les membres utilisent la plateforme.',
    ],

    'switcher' => [
        'label' => 'Établissement affiché',
        'all' => 'Tous les établissements',
        'apply' => 'Afficher cet établissement',
        'inactive' => ':name (inactif)',
        'switched' => 'Vous consultez désormais :institution.',
        'switched_all' => 'Vous consultez désormais tous les établissements.',
        'invalid' => 'Cet établissement est introuvable.',
    ],

    'overview' => [
        'heading' => 'Les établissements en un coup d’œil',
        'description' => 'Membres actifs par type de membre, facultés et comptes en attente d’approbation dans chaque établissement.',
        'columns' => [
            'institution' => 'Établissement',
            'students' => 'Étudiants',
            'teachers' => 'Enseignants',
            'staff' => 'Personnel',
            'alumni' => 'Diplômés',
            'members' => 'Membres actifs',
            'faculties' => 'Facultés',
            'pending' => 'En attente d’approbation',
        ],
        'totals' => 'Tous les établissements',
        'inactive' => 'Inactif',
        'open' => 'Ouvrir la page de :institution',
        'empty' => 'Aucun établissement n’a encore été ajouté.',
    ],

];
