<?php

/*
| Talent profiles (Phase 8 contract §8.1, ADR P8-B): the student's profile form, the directory, the profile view and the
| public page. Owner: p8-talents.
*/

return [

    'placeholder' => [
        'heading' => 'Profils de compétences en préparation',
        'description' => 'Cette page sera bientôt disponible.',
    ],

    'form' => [
        'subheading' => 'Présentez vos compétences et vos centres d’intérêt, et choisissez qui peut consulter votre profil.',
        'sections' => [
            'about' => 'À propos de vous',
            'portfolio' => 'Portfolio',
            'visibility' => 'Visibilité et opportunités',
        ],
        'headline' => 'Titre professionnel',
        'headline_help' => 'Une phrase courte qui résume votre savoir-faire, par exemple « Graphiste et développeuse front-end ».',
        'bio' => 'Présentation',
        'categories' => 'Domaines',
        'skills' => 'Compétences',
        'skills_help' => 'Appuyez sur Entrée après chaque compétence. Maximum : :count compétences.',
        'links' => 'Liens vers vos réalisations',
        'links_help' => 'Liens commençant par https:// uniquement. Maximum : :count liens.',
        'add_link' => 'Ajouter un lien',
        'link_label' => 'Nom du lien',
        'link_url' => 'Lien',
        'https_only' => 'Le lien doit commencer par https://',
        'files' => 'Fichiers du portfolio',
        'files_help' => 'PDF ou images (JPG, PNG, WebP). Maximum : :count fichiers, :size Mo par fichier. Les fichiers restent privés et n’apparaissent jamais sur la page publique.',
        'open' => 'Ouvert aux opportunités',
        'open_help' => 'Indique aux personnes qui consultent votre profil que vous êtes disponible pour un stage, du bénévolat ou un emploi.',
        'visibility' => 'Qui peut voir mon profil ?',
        'public_consent' => 'J’accepte que mon profil de compétences (nom, titre, présentation, domaines et compétences) soit publié sur la page publique des talents, sur Internet.',
        'public_consent_help' => 'Vous pouvez retirer votre consentement à tout moment en choisissant une autre visibilité : votre profil quitte alors immédiatement la page publique.',
        'preview' => 'Aperçu de mon profil',
        'save' => 'Enregistrer le profil',
        'saved' => 'Votre profil de compétences a été enregistré.',
    ],

    'visibility_help' => [
        'private' => 'Vous seul.',
        'institution' => 'Les membres de votre établissement et l’administration de la plateforme.',
        'partners' => 'Les membres de votre établissement et les partenaires agréés de la plateforme.',
        'public' => 'Tout ce qui précède, plus la page publique des talents sur Internet.',
    ],

    'directory' => [
        'search' => 'Rechercher par nom, titre ou compétence',
        'category' => 'Domaine',
        'all_categories' => 'Tous les domaines',
        'open_only' => 'Ouverts aux opportunités uniquement',
        'open' => 'Ouvert aux opportunités',
        'hidden' => 'Masqué',
        'hide' => 'Masquer',
        'show' => 'Afficher',
        'hide_confirm' => 'Masquer ce profil de l’annuaire et de la page publique ?',
        'show_confirm' => 'Afficher à nouveau ce profil ?',
        'hidden_done' => 'Le profil a été masqué.',
        'shown_done' => 'Le profil est de nouveau visible.',
        'empty' => 'Aucun profil ne correspond',
        'empty_help' => 'Essayez d’autres mots-clés ou retirez les filtres.',
    ],

    'view' => [
        'skills' => 'Compétences',
        'portfolio' => 'Portfolio',
    ],

    'public' => [
        'title' => 'Les talents de nos étudiants',
        'intro' => 'Des étudiants qui ont choisi de partager publiquement leur profil de compétences.',
        'empty' => 'Aucun profil public pour le moment.',
    ],

    'errors' => [
        'already_exists' => 'Vous avez déjà un profil de compétences.',
        'consent_required' => 'Vous devez accepter la publication de votre profil avant de choisir ce niveau.',
        'not_allowed' => 'Vous ne pouvez pas effectuer cette action.',
    ],

];
