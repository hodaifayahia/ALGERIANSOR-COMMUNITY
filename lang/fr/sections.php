<?php

/*
 * Admin form labels and help texts of the narrative section types (Phase 3 contract §11.1, owner: T2):
 * hero, who we are, partnership, feature tour, audiences, how it works, live impact, featured now, app showcase,
 * final call to action, values block, pillars, page header, use cases, benefits and free text.
 */

return [

    'common' => [
        'eyebrow' => 'Surtitre (ligne courte au-dessus du titre)',
        'key' => 'Identifiant',
        'key_help' => 'Lettres latines minuscules, chiffres et tirets bas, unique dans la liste, par exemple : sign_up.',
        'title' => 'Titre',
        'text' => 'Texte',
        'label' => 'Libellé',
        'cta' => 'Libellé du bouton',
        'cta_href' => 'Lien du bouton',
        'more_href' => 'Lien « En savoir plus »',
        'primary_cta' => 'Libellé du bouton principal',
        'primary_href' => 'Lien du bouton principal',
        'secondary_cta' => 'Libellé du second bouton',
        'secondary_href' => 'Lien du second bouton',
        'feature_flag' => 'Module concerné',
        'feature_flag_help' => 'Tant que ce module n’est pas disponible, l’élément affiche « Bientôt » et n’a pas de lien.',
        'limit' => 'Nombre d’éléments affichés',
        'company_profile_help' => 'Les textes sur l’entreprise de cette section se modifient sur la page du profil de l’entreprise.',
    ],

    'modules' => [
        'community' => 'Communauté',
        'events' => 'Événements',
        'initiatives' => 'Initiatives',
        'projects' => 'Projets d’avenir',
        'incubator' => 'Incubateur',
        'talents' => 'Talents',
        'academy' => 'Académie ASR',
        'messaging' => 'Messages',
        'gamification' => 'Badges et certificats',
        'partners' => 'Partenaires',
        'news' => 'Actualités',
        'agreements' => 'Accords',
        'announcements' => 'Annonces',
    ],

    'screens' => [
        'feed' => 'Fil d’actualité',
        'qr_ticket' => 'Billet avec code QR',
        'hours_logging' => 'Saisie des heures',
        'chat' => 'Discussion',
        'badges' => 'Badges',
    ],

    'hero' => [
        'variants' => 'Variantes du titre',
        'variant_a' => 'Variante A (par défaut)',
        'variant_b' => 'Variante B (test du titre)',
        'variants_help' => 'La variante B n’est affichée que lorsque le test du titre est activé dans les réglages du site public.',
        'headline' => 'Titre',
        'explanation' => 'Explication',
        'primary_cta' => 'Libellé du bouton d’inscription',
        'promise' => 'Promesse',
        'primary_cta_signed_in' => 'Libellé du bouton pour les membres connectés',
        'secondary_cta' => 'Libellé du bouton de l’application',
        'secondary_cta_prerelease' => 'Libellé du bouton de l’application avant sa sortie',
        'video_label' => 'Description de la vidéo d’arrière-plan',
        'images_alt' => 'Description des photos de terrain',
        'show_counters' => 'Afficher les compteurs en direct',
        'counter_metrics' => 'Compteurs affichés (quatre au plus)',
        'mockup_screens' => 'Écrans de l’application dans les téléphones (trois au plus)',
        'media' => 'Images et vidéo',
        'media_help' => 'Sans image de couverture, l’illustration par défaut est affichée. La vidéo est lue sans son, seulement avec une connexion rapide et si le visiteur accepte les animations.',
    ],

    'who_we_are' => [
        'mission_label' => 'Libellé de la mission',
        'vision_label' => 'Libellé de la vision',
        'values_heading' => 'Titre des valeurs',
        'story_heading' => 'Titre de l’histoire',
        'about_link' => 'Libellé du lien vers la page « À propos »',
    ],

    'partnership' => [
        'diagram_label' => 'Description du schéma du partenariat',
        'parties' => 'Parties',
        'party' => [
            'faculty' => 'La faculté (l’université)',
            'algeriansor' => 'ALGERIANSOR COMMUNITY',
            'students' => 'Les étudiants',
        ],
        'party_help' => 'Le nom de la faculté provient de la faculté pilote choisie sur la page du profil de l’entreprise lorsqu’elle est renseignée.',
        'name' => 'Nom',
        'role' => 'Rôle',
        'detail' => 'Détails',
        'agreement_label' => 'Libellé du statut de l’accord',
        'agreement_link' => 'Libellé du lien vers l’accord',
        'show_agreement_badge' => 'Afficher le statut de l’accord',
    ],

    'feature_tour' => [
        'tablist_label' => 'Description de la liste d’onglets',
        'tabs' => 'Onglets',
        'href' => 'Lien de l’onglet',
        'bullets' => 'Points clés',
        'tab_keys' => 'Onglets affichés sur cette page',
        'tab_keys_help' => 'Laissez vide pour afficher tous les onglets dans l’ordre de la liste.',
    ],

    'audiences' => [
        'cards' => 'Cartes',
        'value' => 'Apport pour ce public',
    ],

    'how_it_works' => [
        'steps' => 'Étapes',
        'video_heading' => 'Titre de la vidéo',
        'show_video' => 'Afficher la vidéo explicative',
        'show_video_help' => 'Le lien de la vidéo se règle sur la page du profil de l’entreprise ; rien n’est chargé depuis YouTube avant le clic du visiteur.',
    ],

    'live_impact' => [
        'metrics_help' => 'Un chiffre sans données, ou sous le seuil de publication, n’est pas affiché.',
        'charts' => 'Graphiques affichés',
        'show_report_link' => 'Afficher le lien vers la page d’impact',
    ],

    'featured_now' => [
        'show_events' => 'Afficher les prochains événements',
        'show_opportunities' => 'Afficher les opportunités ouvertes',
        'show_story' => 'Afficher la dernière histoire d’impact',
    ],

    'app_showcase' => [
        'screens' => 'Écrans',
        'screen' => 'Écran',
        'advantages_heading' => 'Titre des avantages',
        'advantages' => 'Avantages',
        'prerelease' => 'Avant la sortie',
        'prerelease_badge' => 'Badge',
        'prerelease_heading' => 'Titre',
        'prerelease_text' => 'Texte',
        'prerelease_cta' => 'Libellé du bouton (inscription à la lettre d’information)',
    ],

    'final_cta' => [
        'text' => 'Texte',
        'join' => 'Libellé du bouton principal',
        'primary_href' => 'Lien du bouton principal',
        'secondary_label' => 'Libellé du second bouton',
        'secondary_href' => 'Lien du second bouton',
        'secondary_help' => 'Sans second bouton, les boutons de l’application et de contact sont affichés.',
        'download' => 'Libellé du bouton de l’application',
        'download_prerelease' => 'Libellé du bouton de l’application avant sa sortie',
        'contact' => 'Libellé du bouton de contact',
    ],

    'values_block' => [
        'help' => 'Ce bloc affiche le verset et le hadith du fichier des valeurs approuvé ; seul son titre se modifie ici.',
    ],

    'pillars' => [
        'items' => 'Piliers',
        'code' => 'Code court',
        'name' => 'Nom',
        'value' => 'Description',
        'href' => 'Lien',
    ],

    'page_hero' => [
        'image' => 'Illustration',
        'note' => 'Note sous les boutons',
    ],

    'use_cases' => [
        'items' => 'Exemples',
        'cause' => 'Cause concernée',
        'image' => 'Illustration',
    ],

    'benefits' => [
        'items' => 'Avantages',
    ],

    'rich_text' => [
        'body' => 'Texte',
        'body_help' => 'Markdown limité : paragraphes, **gras**, *italique*, listes et liens. Le HTML est supprimé.',
    ],

];
