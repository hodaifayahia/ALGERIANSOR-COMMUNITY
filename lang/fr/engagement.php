<?php

/*
 * Public engagement (Phase 3 contract §8, T5): contact form, newsletter double opt-in, their e-mails and admin
 * notifications, the contact messages and newsletter subscribers resources, and the labels of the engagement
 * section forms. Public copy comes from the owner-approved landing copy.
 */

return [

    'errors' => [
        'rate_limited' => 'Trop de tentatives. Réessayez dans quelques instants.',
    ],

    'contact' => [
        'success' => 'Votre message est bien arrivé ; nous vous répondrons par e-mail.',
        'validation' => [
            'consent' => 'Votre accord est nécessaire pour envoyer le message.',
        ],
    ],

    'newsletter' => [
        'success' => 'Vérifiez votre boîte de réception : nous vous avons envoyé un lien pour confirmer votre abonnement. Vous ne recevrez aucune lettre avant cette confirmation.',
        'validation' => [
            'email' => 'Saisissez une adresse e-mail valide.',
            'consent' => 'Votre accord est nécessaire pour finaliser l’abonnement.',
        ],
        'mail' => [
            'subject' => 'Confirmez votre abonnement à la lettre de la Responsabilité Sociale Algérienne',
            'greeting' => 'Bonjour,',
            'intro' => 'Nous avons reçu une demande d’abonnement de cette adresse à la lettre d’information du programme de la Responsabilité Sociale Algérienne de l’Université de Ghardaïa.',
            'action_intro' => 'Pour confirmer votre abonnement, cliquez sur le bouton ci-dessous :',
            'button' => 'Confirmer mon abonnement',
            'expiry' => 'Ce lien expire dans :hours heures.',
            'ignore' => 'Si vous n’êtes pas à l’origine de cette demande, ignorez ce message : votre adresse ne sera inscrite sur aucune liste et sera supprimée automatiquement.',
            'why' => 'Vous recevez ce message parce que votre adresse a été saisie dans le formulaire d’abonnement du site de la plateforme.',
            'unsubscribe' => 'Vous pouvez retirer votre consentement à tout moment grâce au lien ci-dessous : votre adresse est alors effacée aussitôt, même si vous n’avez pas confirmé votre abonnement.',
            'unsubscribe_link' => 'Me désabonner et effacer mon adresse',
            'signature' => 'L’équipe du programme de la Responsabilité Sociale Algérienne',
        ],
    ],

    'notifications' => [
        'new_contact' => [
            'title' => 'Nouveau message de contact',
            'body' => ':name a écrit au sujet de « :category ».',
            'action' => 'Ouvrir le message',
        ],
    ],

    'admin' => [
        'common' => [
            'not_set' => 'Non renseigné',
            'more_actions' => 'Autres actions',
            'status' => 'Statut',
        ],

        'contact_messages' => [
            'navigation_badge' => 'Nouveaux messages',
            'search_placeholder' => 'Rechercher par nom, e-mail ou objet',
            'empty_state' => [
                'heading' => 'Aucun message de contact',
                'description' => 'Les messages envoyés depuis le formulaire de contact du site public apparaissent ici.',
            ],
            'sections' => [
                'message' => 'Message',
                'sender' => 'Expéditeur',
                'handling' => 'Traitement',
                'consent' => 'Consentement',
            ],
            'fields' => [
                'name' => 'Nom',
                'received_at' => 'Reçu',
                'account' => 'Compte membre',
                'guest' => 'Envoyé sans connexion',
                'locale' => 'Langue du formulaire',
            ],
            'actions' => [
                'reply' => 'Répondre par e-mail',
                'reply_subject' => 'Re : :subject',
                'mark_in_progress' => 'Marquer en cours',
                'mark_answered' => 'Marquer comme répondu',
                'mark_closed' => 'Clore',
                'mark_spam' => 'Marquer comme indésirable',
                'status_changed' => 'Statut mis à jour.',
                'assign_to_me' => 'M’attribuer le message',
                'assigned' => 'Le message vous est attribué.',
                'note' => 'Note interne',
                'note_help' => 'Visible des administrateurs uniquement ; jamais envoyée à l’expéditeur.',
                'note_saved' => 'Note enregistrée.',
            ],
        ],

        'newsletter_subscribers' => [
            'search_placeholder' => 'Rechercher par adresse e-mail',
            'empty_state' => [
                'heading' => 'Aucun abonné',
                'description' => 'Les adresses inscrites depuis le formulaire de la lettre d’information du site public apparaissent ici.',
            ],
            'sections' => [
                'subscription' => 'Abonnement',
                'consent' => 'Consentement',
            ],
            'fields' => [
                'account' => 'Compte membre',
                'locale' => 'Langue de la lettre',
                'subscribed_at' => 'Inscription',
            ],
            'export' => [
                'label' => 'Exporter les confirmés (CSV)',
                'modal_heading' => 'Exporter les abonnés confirmés',
                'modal_description' => 'Le fichier ne contient que les adresses confirmées (e-mail, langue, date de confirmation, version du consentement) avec le lien de désabonnement personnel de chaque abonné : insérez ce lien dans chaque e-mail que vous lui envoyez. Conservez le fichier sur un appareil protégé et supprimez-le après usage.',
                'submit' => 'Télécharger',
                'filename' => 'abonnes-lettre-information',
            ],
        ],
    ],

    'section_forms' => [
        'eyebrow' => 'Surtitre',
        'newsletter_heading' => 'Titre de la lettre d’information',
        'newsletter_intro' => 'Introduction de la lettre d’information',
        'social_heading' => 'Titre des réseaux sociaux',
        'social_intro' => 'Introduction des réseaux sociaux',
        'news_limit' => 'Nombre d’actualités',
        'show_latest_video' => 'Afficher la dernière vidéo',
        'show_latest_video_help' => 'La vidéo indiquée dans le profil de l’entreprise ; elle ne se charge depuis YouTube qu’après un clic.',
        'map_heading' => 'Titre de la carte',
        'press' => 'Contact presse',
        'press_help' => 'Affiche l’adresse e-mail presse au lieu de l’adresse générale, sans la carte.',
        'categories' => 'Sujets proposés',
        'categories_help' => 'Laissez vide pour proposer tous les sujets.',
        'source' => 'Emplacement (pour les statistiques)',
        'source_help' => 'Lettres latines minuscules, chiffres et tirets bas uniquement, par exemple : about_page.',
    ],

];
