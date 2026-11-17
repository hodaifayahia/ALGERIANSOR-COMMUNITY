<?php

/*
 * Admin strings of the public site's content library (Phase 3, T3): section settings of the testimonials, partners,
 * team, media mentions and FAQ sections, and the site images, FAQ, testimonials, team and media mentions resources.
 */

return [
    'common' => [
        'more_actions' => 'Plus d’actions',
        'translations_help' => 'L’arabe est obligatoire. Le français et l’anglais sont facultatifs : le site public affiche l’arabe lorsqu’une traduction manque.',
        'markdown_help' => 'Markdown limité : **gras**, *italique*, listes et liens. Le HTML est supprimé.',
        'sort_order_help' => 'Les plus petits nombres passent en premier. Vous pouvez aussi glisser les lignes dans la liste.',
        'image_help' => 'JPEG, PNG ou WebP (pas de SVG), jusqu’à :size Mo. Le site public affiche des copies réencodées, sans données de localisation ni d’appareil.',
    ],

    'sections' => [
        'eyebrow' => 'Surtitre (courte ligne au-dessus du titre)',
        'testimonials' => [
            'audiences' => 'Publics affichés',
            'audiences_help' => 'Aucun coché : tous les publics.',
            'limit' => 'Nombre maximal de témoignages',
            'show_consent_note' => 'Afficher la mention sur le consentement',
        ],
        'partners' => [
            'tiers' => 'Niveaux de partenaires affichés',
            'tiers_help' => 'Aucun coché : tous les niveaux. Les organisations sans niveau sont toujours affichées en dernier. Une organisation apparaît lorsque « Visible publiquement » est activé dans sa fiche.',
            'show_agreements' => 'Afficher les accords signés',
            'show_become_partner' => 'Afficher le lien « Devenir partenaire »',
        ],
        'team' => [
            'groups' => 'Groupes affichés',
            'groups_help' => 'Aucun coché : tous les groupes. Seuls les membres publiés apparaissent.',
        ],
        'media_mentions' => [
            'limit' => 'Nombre maximal de mentions (les plus récentes d’abord)',
        ],
        'faq' => [
            'categories' => 'Catégories affichées',
            'categories_help' => 'Aucune cochée : toutes les catégories.',
            'show_more_link' => 'Afficher le lien vers la page de contact',
        ],
    ],

    'site_images' => [
        'subheading' => 'Chaque image du site public peut être remplacée ici. Tant qu’aucune image n’est téléversée, l’illustration par défaut est affichée.',
        'sections' => [
            'image' => 'Image',
            'alt' => 'Texte alternatif',
        ],
        'fields' => [
            'key' => 'Clé',
            'group' => 'Groupe',
            'preview' => 'Aperçu',
            'default' => 'Illustration par défaut',
            'image' => 'Image téléversée',
            'image_help' => 'JPEG, PNG ou WebP (pas de SVG), jusqu’à :size Mo. L’original reste privé ; le site public affiche des copies réencodées, sans données de localisation ni d’appareil.',
            'dimensions' => 'Taille recommandée : :width × :height pixels.',
            'alt' => 'Texte alternatif',
            'alt_help' => 'Décrivez l’image pour les personnes qui ne peuvent pas la voir. Obligatoire en arabe dès qu’une image est téléversée ; laissez-le vide pour une image purement décorative.',
            'alt_attribute' => 'texte alternatif (:locale)',
            'no_alt' => 'Pas de texte alternatif',
            'customized' => 'Image téléversée',
        ],
        'groups' => [
            'placeholder' => 'Illustrations',
            'hero' => 'En-tête de l’accueil',
            'app' => 'Écrans de l’application',
            'feature' => 'Visite des fonctionnalités',
            'how_it_works' => 'Comment ça marche',
            'contact' => 'Contact',
            'about' => 'À propos',
            'install' => 'Guide d’installation',
            'og' => 'Partage sur les réseaux sociaux',
        ],
        'actions' => [
            'reset' => [
                'label' => 'Rétablir l’illustration par défaut',
                'modal_heading' => 'Rétablir cette image ?',
                'modal_description' => 'L’image téléversée est supprimée et l’illustration par défaut est de nouveau affichée.',
                'submit' => 'Rétablir',
                'success' => 'L’illustration par défaut est de nouveau affichée.',
            ],
        ],
        'empty_state' => [
            'heading' => 'Aucune image du site pour le moment',
            'description' => 'Les images du site sont créées par le peuplement du site public.',
        ],
    ],

    'faq' => [
        'sections' => [
            'classification' => 'Catégorie et publication',
            'translations' => 'Question et réponse',
        ],
        'empty_state' => [
            'heading' => 'Aucune question pour le moment',
            'description' => 'Ajoutez les questions que les visiteurs posent le plus souvent.',
        ],
    ],

    'testimonials' => [
        'sections' => [
            'testimonial' => 'Témoignage',
            'translations' => 'Auteur et citation',
            'translations_help' => 'L’arabe est obligatoire. Écrivez le nom de l’auteur en arabe, et sa graphie latine en français et en anglais.',
            'media' => 'Photo et vidéo',
            'consent' => 'Consentement (loi 18-07)',
            'consent_help' => 'Un témoignage n’est publié qu’une fois le consentement enregistré. La photo exige le consentement à la photo et la vidéo le consentement à la vidéo.',
            'publication' => 'Publication',
        ],
        'fields' => [
            'consent' => 'Consentement enregistré',
            'organization_help' => 'Pour le témoignage d’un partenaire : l’organisation partenaire.',
            'author_role_help' => 'Par exemple : étudiante en master, faculté ou organisation.',
            'context_help' => 'Ce à quoi la personne a participé.',
            'photo_help' => 'Affichée seulement avec le consentement à la photo. JPEG, PNG ou WebP (pas de SVG), jusqu’à :size Mo ; le site public affiche des copies réencodées, sans données de localisation.',
            'video_help' => 'Une adresse YouTube. Affichée seulement avec le consentement à la vidéo, et chargée uniquement au clic du visiteur.',
            'consent_given_at_help' => 'Date à laquelle la personne a accepté la publication.',
            'consent_photo_help' => 'La personne a accepté la publication de sa photo.',
            'consent_video_help' => 'La personne a accepté la publication de sa vidéo.',
            'consent_note_help' => 'Comment et sous quelle forme le consentement a été donné. Jamais affiché publiquement.',
            'consent_document_help' => 'Le formulaire de consentement signé (PDF, JPEG ou PNG, jusqu’à :size Mo). Conservé de façon privée ; seuls les administrateurs habilités peuvent le voir et le télécharger.',
            'status_help' => 'Le statut change au moyen des actions de validation.',
            'is_featured_help' => 'Les témoignages mis en avant sont affichés en premier.',
        ],
        'actions' => [
            'approve' => [
                'label' => 'Approuver',
                'modal_heading' => 'Approuver ce témoignage ?',
                'modal_description' => 'Il apparaîtra sur le site public avec le contenu et les médias que son auteur a acceptés.',
                'submit' => 'Approuver',
                'success' => 'Le témoignage est approuvé.',
            ],
            'reject' => [
                'label' => 'Refuser',
                'modal_heading' => 'Refuser ce témoignage ?',
                'reason' => 'Motif',
                'reason_help' => 'Conservé avec le témoignage pour l’équipe ; jamais affiché publiquement.',
                'submit' => 'Refuser',
                'success' => 'Le témoignage est refusé.',
            ],
            'archive' => [
                'label' => 'Archiver',
                'modal_heading' => 'Archiver ce témoignage ?',
                'modal_description' => 'Il n’apparaîtra plus sur le site public. Vous pourrez l’approuver de nouveau plus tard.',
                'submit' => 'Archiver',
                'success' => 'Le témoignage est archivé.',
            ],
            'withdraw_consent' => [
                'label' => 'Retirer le consentement',
                'modal_heading' => 'Enregistrer le retrait du consentement ?',
                'modal_description' => 'Le consentement est effacé, la photo et le document de consentement sont définitivement supprimés et le témoignage est archivé. Cette action est irréversible.',
                'submit' => 'Retirer le consentement',
                'success' => 'Consentement retiré : le témoignage est archivé et ses fichiers sont supprimés.',
            ],
            'download_consent' => [
                'label' => 'Télécharger le document de consentement',
            ],
        ],
        'returned_to_pending' => 'Le témoignage approuvé a été modifié : il est de nouveau en attente jusqu’à son approbation.',
        'empty_state' => [
            'heading' => 'Aucun témoignage pour le moment',
            'description' => 'Ajoutez des témoignages avec le consentement de leurs auteurs, puis approuvez-les.',
        ],
    ],

    'team' => [
        'sections' => [
            'identity' => 'Identité',
            'translations' => 'Rôle et biographie',
            'photo' => 'Photo',
            'photo_help' => 'Une photo ne peut être ajoutée qu’une fois le consentement à la photo enregistré. Effacer la date de consentement supprime la photo.',
            'publication' => 'Publication',
        ],
        'fields' => [
            'name_latin_help' => 'La graphie latine, comme sur les documents officiels.',
            'role' => 'Rôle dans le programme',
            'photo_consent_help' => 'Date à laquelle la personne a accepté la publication de sa photo.',
            'is_published_help' => 'Les membres non publiés n’apparaissent jamais sur le site public.',
        ],
        'actions' => [
            'withdraw_consent' => [
                'label' => 'Retirer le consentement',
                'modal_heading' => 'Enregistrer le retrait du consentement ?',
                'modal_description' => 'Le consentement à la photo est effacé, la photo est définitivement supprimée et le membre est dépublié. Cette action est irréversible.',
                'submit' => 'Retirer le consentement',
                'success' => 'Consentement retiré : la photo est supprimée et le membre est dépublié.',
            ],
        ],
        'empty_state' => [
            'heading' => 'Aucun membre de l’équipe pour le moment',
            'description' => 'Ajoutez les membres de l’équipe et les coordinateurs de l’université, puis publiez-les.',
        ],
    ],

    'media_mentions' => [
        'sections' => [
            'piece' => 'Article ou émission',
            'translations' => 'Média et titre',
            'logo' => 'Logo du média',
        ],
        'fields' => [
            'language_help' => 'Langue de l’article ou de l’émission.',
            'url_help' => 'Adresse complète commençant par https://. Laissez vide si le contenu n’est pas en ligne.',
            'undated' => 'Sans date',
        ],
        'empty_state' => [
            'heading' => 'Aucune mention dans les médias pour le moment',
            'description' => 'Ajoutez les articles et les émissions consacrés au programme.',
        ],
    ],
];
