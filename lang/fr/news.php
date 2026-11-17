<?php

/*
| News (Phase 8, ADR P8-F): the admin resource of news articles and the public news pages.
*/

return [

    'placeholder' => [
        'heading' => 'Les actualités sont en préparation',
        'description' => 'Cette page sera bientôt disponible.',
    ],

    'public' => [
        'title' => 'Actualités',
        'intro' => 'Les dernières nouvelles de la responsabilité sociale algérienne et de ses activités.',
        'empty' => 'Aucune actualité publiée pour le moment.',
    ],

    'status' => [
        'label' => 'Statut',
        'draft' => 'Brouillon',
        'scheduled' => 'Programmée',
        'published' => 'Publiée',
    ],

    'form' => [
        'sections' => [
            'content' => 'Contenu de l’actualité',
            'publication' => 'Publication',
            'cover' => 'Image de couverture',
        ],
        'content_help' => 'L’arabe est obligatoire ; sans traduction française ou anglaise, le texte arabe s’affiche.',
        'slug_help' => 'Lettres latines minuscules, chiffres et tirets uniquement. Laissez vide pour le générer à partir du titre français ou anglais.',
        'published_at_help' => 'Laissez vide pour garder un brouillon, ou choisissez une date future pour programmer la publication.',
        'cover_help' => 'Image JPEG, PNG ou WebP, recadrée en 1200×630, de :size Mo au plus.',
    ],

    'actions' => [
        'publish' => 'Publier maintenant',
        'unpublish' => 'Dépublier',
        'view_on_site' => 'Voir sur le site',
        'published' => 'L’actualité est publiée.',
        'unpublished' => 'L’actualité est repassée en brouillon.',
    ],

    'errors' => [
        'slug_taken' => 'Cet identifiant est déjà utilisé par une autre actualité.',
        'slug_invalid' => 'L’identifiant n’accepte que des lettres latines minuscules, des chiffres et des tirets.',
        'title_required' => 'Le titre en arabe est obligatoire.',
        'body_required' => 'Le texte en arabe est obligatoire.',
        'not_allowed' => 'Vous ne pouvez pas effectuer cette action.',
    ],

];
