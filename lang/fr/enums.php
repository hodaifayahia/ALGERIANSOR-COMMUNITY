<?php

return [

    'role' => [
        'admin' => 'Administrateur',
        'institution_admin' => 'Administrateur d’établissement',
        'teacher' => 'Enseignant',
        'student' => 'Étudiant',
        'partner' => 'Partenaire',
        'media_cell' => 'Cellule médias et communication',
    ],

    'member_type' => [
        'student' => 'Étudiant',
        'teacher' => 'Enseignant',
        'staff' => 'Personnel',
        'alumni' => 'Diplômé',
    ],

    'organization_type' => [
        'company' => 'Entreprise',
        'startup' => 'Start-up',
        'association' => 'Association',
        'ngo' => 'ONG',
        'cooperative' => 'Coopérative',
        'foundation' => 'Fondation',
        'public_institution' => 'Institution publique',
        'media' => 'Média',
        'training' => 'Organisme de formation',
        'other' => 'Autre',
    ],

    'partner_tier' => [
        'strategic' => 'Partenaire stratégique',
        'supporting' => 'Partenaire de soutien',
        'media' => 'Partenaire média',
    ],

    'partner_application_status' => [
        'pending' => 'En attente',
        'approved' => 'Approuvée',
        'rejected' => 'Refusée',
    ],

    'partnership_interest' => [
        'host_volunteers' => 'Accueillir des bénévoles',
        'publish_opportunities' => 'Publier des offres de stage ou de bénévolat',
        'sponsor' => 'Parrainer des événements ou des défis',
        'expertise' => 'Apporter expertise et mentorat',
        'media_coverage' => 'Couverture médiatique',
        'other' => 'Autre',
    ],

    'organization_member_role' => [
        'owner' => 'Responsable',
        'member' => 'Membre',
    ],

    'academic_level' => [
        'l1' => 'Licence 1 (L1)',
        'l2' => 'Licence 2 (L2)',
        'l3' => 'Licence 3 (L3)',
        'm1' => 'Master 1 (M1)',
        'm2' => 'Master 2 (M2)',
        'phd' => 'Doctorat',
    ],

    'academic_cycle' => [
        'licence' => 'Licence',
        'master' => 'Master',
        'doctorate' => 'Doctorat',
    ],

    'account_status' => [
        'pending' => 'En attente',
        'active' => 'Actif',
        'suspended' => 'Suspendu',
        'rejected' => 'Refusé',
    ],

    'locale' => [
        'ar' => 'Arabe',
        'fr' => 'Français',
        'en' => 'Anglais',
    ],

    'profile_visibility' => [
        'public' => 'Public',
        'platform' => 'Membres de la plateforme',
        'private' => 'Privé',
    ],

    'profile_visibility_description' => [
        'public' => 'Votre profil apparaît dans l’annuaire public des talents et tout visiteur peut le consulter.',
        'platform' => 'Seuls les membres inscrits sur la plateforme peuvent consulter votre profil.',
        'private' => 'Votre profil reste masqué pour tous, à l’exception de l’équipe du programme.',
    ],

    /*
    | Site public (phase 3).
    */
    'public_page_key' => [
        'home' => 'Accueil',
        'about' => 'À propos',
        'app' => 'Application',
        'for_students' => 'Pour les étudiants',
        'for_teachers' => 'Pour les enseignants',
        'for_partners' => 'Pour les partenaires',
        'impact' => 'Impact',
        'media_kit' => 'Kit média',
        'contact' => 'Contact',
    ],

    'legal_page_key' => [
        'privacy' => 'Politique de confidentialité',
        'terms' => 'Conditions d’utilisation',
        'cookies' => 'Politique relative aux cookies',
    ],

    'section_type' => [
        'hero' => 'Bandeau principal',
        'who_we_are' => 'Qui sommes-nous',
        'partnership' => 'Le partenariat',
        'feature_tour' => 'Visite des fonctionnalités',
        'audiences' => 'Publics',
        'how_it_works' => 'Comment ça marche',
        'live_impact' => 'Impact en direct',
        'featured_now' => 'À la une',
        'app_showcase' => 'Présentation de l’application',
        'final_cta' => 'Appel à l’action final',
        'values_block' => 'Valeurs',
        'pillars' => 'Piliers',
        'page_hero' => 'En-tête de page',
        'use_cases' => 'Cas d’usage',
        'benefits' => 'Avantages',
        'rich_text' => 'Texte libre',
        'testimonials' => 'Témoignages',
        'partners' => 'Partenaires',
        'team' => 'Équipe',
        'media_mentions' => 'Dans les médias',
        'faq' => 'Questions fréquentes',
        'story_timeline' => 'Histoire et chronologie',
        'mission_vision_values' => 'Mission, vision et valeurs',
        'asr_concept' => 'Le concept du programme',
        'agreement' => 'Convention de partenariat',
        'app_download' => 'Téléchargement de l’application',
        'install_guide' => 'Guide d’installation',
        'app_requirements' => 'Configuration requise',
        'app_permissions' => 'Autorisations de l’application',
        'app_releases' => 'Historique des versions',
        'app_troubleshooting' => 'Dépannage',
        'impact_reports' => 'Rapports d’impact',
        'brand_assets' => 'Logos et éléments de marque',
        'brand_colors' => 'Couleurs de la marque',
        'official_descriptions' => 'Descriptions officielles',
        'press_photos' => 'Photos de presse',
        'fact_sheet' => 'Fiche d’information',
        'contact_form' => 'Formulaire de contact',
        'contact_details' => 'Coordonnées',
        'news_social' => 'Actualités et réseaux sociaux',
        'newsletter_signup' => 'Inscription à la newsletter',
        'partner_application_form' => 'Demande de partenariat',
    ],

    'section_empty_behaviour' => [
        'hide' => 'Masquer la section',
        'empty_state' => 'Afficher un message explicatif',
    ],

    'section_source' => [
        'live' => 'Données en direct',
        'showcase' => 'Contenu de démonstration',
        'static' => 'Contenu fixe',
        'empty' => 'Aucune donnée',
    ],

    'faq_category' => [
        'general' => 'Général',
        'students' => 'Étudiants',
        'teachers' => 'Enseignants',
        'partners' => 'Partenaires',
        'app' => 'L’application',
        'privacy' => 'Confidentialité',
    ],

    'testimonial_audience' => [
        'student' => 'Étudiant',
        'teacher' => 'Enseignant',
        'partner' => 'Partenaire',
        'alumni' => 'Diplômé',
    ],

    'testimonial_status' => [
        'pending' => 'En attente',
        'approved' => 'Approuvé',
        'rejected' => 'Refusé',
        'archived' => 'Archivé',
    ],

    'team_group' => [
        'community' => 'Équipe d’ALGERIANSOR COMMUNITY',
        'university' => 'Coordinateurs de l’Université de Ghardaïa',
    ],

    'media_mention_kind' => [
        'press' => 'Presse écrite',
        'online' => 'Presse en ligne',
        'tv' => 'Télévision',
        'radio' => 'Radio',
        'podcast' => 'Podcast',
    ],

    'agreement_status' => [
        'proposed' => 'Proposée',
        'under_negotiation' => 'En négociation',
        'signed' => 'Signée',
        'active' => 'En vigueur',
        'expired' => 'Expirée',
        'terminated' => 'Résiliée',
    ],

    'agreement_type' => [
        'framework' => 'Convention-cadre',
        'partnership' => 'Convention de partenariat',
        'mou' => 'Protocole d’accord',
    ],

    'app_release_status' => [
        'draft' => 'Brouillon',
        'published' => 'Publiée',
        'withdrawn' => 'Retirée',
    ],

    'contact_category' => [
        'student' => 'Question d’étudiant',
        'teacher' => 'Question d’enseignant',
        'partnership' => 'Partenariat',
        'press' => 'Presse et médias',
        'technical' => 'Problème technique',
    ],

    'contact_message_status' => [
        'new' => 'Nouveau',
        'in_progress' => 'En cours',
        'answered' => 'Répondu',
        'closed' => 'Clôturé',
        'spam' => 'Indésirable',
    ],

    'newsletter_subscription_status' => [
        'pending' => 'En attente de confirmation',
        'confirmed' => 'Confirmé',
    ],

    'public_metric' => [
        'members' => 'Membres',
        'students' => 'Étudiants',
        'teachers' => 'Enseignants',
        'staff' => 'Personnels',
        'verified_hours' => 'Heures de bénévolat vérifiées',
        'initiatives_completed' => 'Initiatives menées',
        'beneficiaries' => 'Bénéficiaires',
        'partners' => 'Partenaires',
        'projects_incubated' => 'Projets incubés',
        'app_downloads' => 'Téléchargements de l’application',
    ],

    'public_chart' => [
        'hours_per_month' => 'Heures vérifiées par mois',
        'members_by_faculty' => 'Membres par faculté',
        'initiatives_per_sdg' => 'Initiatives par objectif de développement durable',
    ],

    'conversion_event_type' => [
        'page_view' => 'Page vue',
        'hero_impression' => 'Affichage du bandeau principal',
        'cta_join' => 'Clic « Rejoindre »',
        'cta_download_app' => 'Clic « Télécharger l’application »',
        'cta_become_partner' => 'Clic « Devenir partenaire »',
        'cta_contact' => 'Clic « Nous contacter »',
        'cta_newsletter' => 'Clic « Newsletter »',
        'apk_download' => 'Téléchargement de l’APK',
        'sign_up' => 'Inscription',
        'newsletter_subscribed' => 'Inscription à la newsletter',
        'newsletter_confirmed' => 'Confirmation de l’inscription à la newsletter',
        'contact_submitted' => 'Message de contact envoyé',
        'partner_application_submitted' => 'Demande de partenariat envoyée',
        'app_login' => 'Connexion depuis l’application',
    ],

    'hero_experiment_mode' => [
        'single' => 'Version unique',
        'split' => 'Test A/B entre deux versions',
    ],

    'space_kind' => [
        'community' => 'Espace',
        'club' => 'Club',
    ],

    'space_access' => [
        'open' => 'Ouvert',
        'request' => 'Sur demande',
        'invite' => 'Sur invitation uniquement',
    ],

    'space_role' => [
        'owner' => 'Responsable de l’espace',
        'moderator' => 'Coordinateur',
        'member' => 'Membre',
    ],

    'space_member_status' => [
        'pending' => 'En attente d’approbation',
        'invited' => 'Invité',
        'active' => 'Membre actif',
        'banned' => 'Banni',
    ],

    'club_office' => [
        'president' => 'Président',
        'secretary' => 'Secrétaire général',
        'treasurer' => 'Trésorier',
    ],

    'post_type' => [
        'discussion' => 'Discussion',
        'question' => 'Question',
        'reflection' => 'Réflexion',
        'resource' => 'Ressource',
        'poll' => 'Sondage',
    ],

    'reaction_type' => [
        'like' => 'J’aime',
        'insightful' => 'Instructif',
        'support' => 'Soutien',
        'celebrate' => 'Bravo',
    ],

    'report_reason' => [
        'spam' => 'Contenu indésirable ou publicitaire',
        'harassment' => 'Harcèlement ou intimidation',
        'hate' => 'Discours haineux',
        'misinformation' => 'Information trompeuse',
        'inappropriate' => 'Contenu inapproprié',
        'other' => 'Autre motif',
    ],

    'report_status' => [
        'open' => 'En attente d’examen',
        'dismissed' => 'Classé sans suite',
        'actioned' => 'Traité',
    ],

    'feed_tab' => [
        'latest' => 'Les plus récents',
        'popular' => 'Les plus actifs cette semaine',
        'spaces' => 'Mes espaces',
        'saved' => 'Enregistrés',
    ],

    'mute_duration' => [
        '1d' => 'Un jour',
        '7d' => 'Une semaine',
        '30d' => 'Un mois',
    ],

    'conversation_type' => [
        'direct' => 'Conversation privée',
        'group' => 'Groupe',
    ],

    'notification_category' => [
        'announcements' => 'Annonces',
        'community' => 'Communauté',
        'events' => 'Événements',
        'volunteering' => 'Bénévolat',
        'projects' => 'Projets et incubation',
        'recognition' => 'Reconnaissance et certificats',
        'administration' => 'Tâches d’administration',
        'account' => 'Compte et sécurité',
    ],

    'announcement_priority' => [
        'normal' => 'Normale',
        'important' => 'Importante',
        'urgent' => 'Urgente',
    ],

    'announcement_audience' => [
        'all' => 'Tout le monde',
        'role' => 'Par rôle',
        'faculty' => 'Par faculté',
        'department' => 'Par département',
        'level' => 'Par niveau',
        'space' => 'Un espace',
    ],

    'event_format' => [
        'on_site' => 'Présentiel',
        'online' => 'En ligne',
        'hybrid' => 'Hybride',
    ],

    'event_type' => [
        'workshop' => 'Atelier',
        'field_action' => 'Action de terrain',
        'conference' => 'Séminaire ou conférence',
        'campaign' => 'Campagne',
        'other' => 'Autre',
    ],

    'event_status' => [
        'draft' => 'Brouillon',
        'published' => 'Publié',
        'cancelled' => 'Annulé',
    ],

    'registration_status' => [
        'registered' => 'Inscrit',
        'waitlisted' => 'En liste d’attente',
        'cancelled' => 'Annulée',
    ],

    'initiative_status' => [
        'draft' => 'Brouillon',
        'open' => 'Inscriptions ouvertes',
        'closed' => 'Inscriptions closes',
        'completed' => 'Terminée',
    ],

    'volunteer_status' => [
        'active' => 'Bénévole actif',
        'withdrawn' => 'S’est retiré',
        'removed' => 'Retiré par l’encadrant',
    ],

    'hours_status' => [
        'pending' => 'En attente de validation',
        'approved' => 'Validées',
        'rejected' => 'Refusées',
    ],

    'project_status' => [
        'draft' => 'Brouillon',
        'submitted' => 'Soumis',
        'under_review' => 'En évaluation',
        'needs_changes' => 'Modifications demandées',
        'accepted' => 'Accepté',
        'in_progress' => 'En cours de réalisation',
        'completed' => 'Réalisé',
        'rejected' => 'Refusé',
    ],

    'project_category' => [
        'environment' => 'Environnement',
        'education' => 'Éducation',
        'health' => 'Santé',
        'culture' => 'Culture et patrimoine',
        'digital' => 'Numérique',
        'solidarity' => 'Solidarité sociale',
        'csr_accounting' => 'Comptabilité de la RSE',
        'other' => 'Autre',
    ],

    'project_member_role' => [
        'lead' => 'Chef d’équipe',
        'member' => 'Membre',
    ],

    'review_criterion' => [
        'relevance' => 'Pertinence',
        'feasibility' => 'Faisabilité',
        'impact' => 'Impact',
        'innovation' => 'Innovation',
        'sustainability' => 'Durabilité',
    ],

    'review_recommendation' => [
        'accept' => 'Accepter',
        'revise' => 'Réviser',
        'reject' => 'Refuser',
    ],

    'mfi_stage' => [
        'idea' => 'Idée',
        'validation' => 'Validation',
        'prototype' => 'Prototype',
        'pitch' => 'Pitch devant le jury',
        'launch' => 'Lancement',
    ],

    'stage_submission_status' => [
        'pending' => 'En attente d’examen',
        'approved' => 'Validée',
        'returned' => 'Renvoyée pour modification',
    ],

    'pitch_day_status' => [
        'draft' => 'Brouillon',
        'scoring' => 'Notation en cours',
        'closed' => 'Clôturée',
    ],

    'pitch_criterion' => [
        'problem' => 'Clarté du problème',
        'solution' => 'Solution',
        'market' => 'Marché',
        'team' => 'Équipe',
        'presentation' => 'Qualité de la présentation',
    ],

    'talent_visibility' => [
        'private' => 'Moi seulement',
        'institution' => 'Membres de mon établissement',
        'partners' => 'Mon établissement et les partenaires',
        'public' => 'Public',
    ],

    'talent_category' => [
        'programming' => 'Programmation',
        'design' => 'Design',
        'media' => 'Médias et photographie',
        'writing' => 'Écriture et rédaction',
        'languages' => 'Langues et traduction',
        'arts' => 'Arts',
        'sports' => 'Sport',
        'entrepreneurship' => 'Entrepreneuriat',
        'research' => 'Recherche scientifique',
        'community_service' => 'Action communautaire',
        'other' => 'Autres domaines',
    ],

    'news_category' => [
        'announcement' => 'Annonce',
        'event_recap' => 'Retour sur un événement',
        'partnership' => 'Partenariat',
        'achievement' => 'Réussite',
        'press' => 'Dans la presse',
        'other' => 'Autre',
    ],

    'newsletter_issue_status' => [
        'draft' => 'Brouillon',
        'sending' => 'Envoi en cours',
        'sent' => 'Envoyée',
        'failed' => 'Échec de l’envoi',
    ],

    'point_source' => [
        'event_attended' => 'Présence à un événement',
        'volunteer_hours' => 'Heures de bénévolat validées',
        'project_accepted' => 'Projet accepté',
        'best_answer' => 'Meilleure réponse',
        'manual' => 'Ajustement manuel',
    ],

    'badge_metric' => [
        'total_points' => 'Total des points',
        'events_attended' => 'Événements suivis',
        'volunteer_hours' => 'Heures de bénévolat',
        'projects_accepted' => 'Projets acceptés',
        'best_answers' => 'Meilleures réponses',
    ],

    'certificate_type' => [
        'event_attendance' => 'Présence à un événement',
        'volunteer_hours' => 'Heures de bénévolat',
        'project_accepted' => 'Projet accepté',
        'manual' => 'Certificat de reconnaissance',
    ],

    'certificate_status' => [
        'valid' => 'Valide',
        'revoked' => 'Révoqué',
        'not_found' => 'Introuvable',
    ],

    'leaderboard_period' => [
        'all' => 'Depuis le début',
        'month' => 'Ce mois-ci',
    ],

    'calendar_entry_kind' => [
        'organised_event' => 'Événement que j’organise',
        'registered_event' => 'Événement où je suis inscrit',
        'initiative_session' => 'Séance de bénévolat',
    ],

    'device_platform' => [
        'android' => 'Android',
        'ios' => 'iPhone (iOS)',
        'web' => 'Navigateur web',
    ],

    'search_type' => [
        'spaces' => 'Espaces et clubs',
        'posts' => 'Publications',
        'events' => 'Événements',
        'initiatives' => 'Initiatives bénévoles',
        'projects' => 'Projets',
        'news' => 'Actualités',
        'talents' => 'Talents',
        'announcements' => 'Annonces',
    ],

    'help_guide' => [
        'student' => 'Étudiant',
        'teacher' => 'Enseignant',
        'admin' => 'Administrateur',
        'institution_admin' => 'Administrateur d’établissement',
        'partner' => 'Partenaire',
        'getting_started' => 'Premiers pas',
        'community' => 'Communauté',
        'messages_announcements' => 'Messages et annonces',
        'notifications' => 'Notifications',
        'events_volunteering' => 'Événements et bénévolat',
        'projects_incubator' => 'Projets et incubateur',
        'talents' => 'Talents',
        'recognition' => 'Reconnaissance et certificats',
        'news_newsletter' => 'Actualités et newsletter',
        'mobile_app' => 'Application Android',
        'privacy' => 'Confidentialité',
    ],

];
