<?php

/*
| Formulaire public « Devenir partenaire » (ADR-044) : messages de validation, messages flash et les deux e-mails
| d’une nouvelle demande. Le texte décrit uniquement le fonctionnement de la plateforme (contrat de la phase 2, §7.7).
*/

return [

    'validation' => [
        'contact_name_ar_script' => 'Écrivez le nom en caractères arabes, ou laissez le champ vide.',
        'contact_email_pending' => 'Une demande envoyée avec cette adresse e-mail est déjà en attente d’examen.',
        'contact_phone_format' => 'Saisissez un numéro de téléphone valide : chiffres, espaces et un + facultatif au début.',
        'interests_required' => 'Choisissez au moins une contribution.',
        'interests_invalid' => 'Choisissez les contributions dans la liste.',
        'privacy_consent' => 'Votre accord est nécessaire pour envoyer la demande.',
        'terms' => 'Acceptez les conditions d’utilisation pour envoyer la demande.',
        'rate_limited' => 'Trop de demandes ont été envoyées récemment depuis cette connexion ou avec cette adresse e-mail. Réessayez plus tard.',
        'not_pending' => 'Cette demande a déjà été examinée ou retirée : elle ne peut plus être retirée.',
    ],

    'flash' => [
        'submitted' => 'Votre demande de partenariat a bien été envoyée.',
        'withdrawn' => 'Votre demande de partenariat a été retirée.',
    ],

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'greeting_generic' => 'Bonjour,',
        'salutation' => 'L’équipe de la :app',

        'received' => [
            'subject' => 'Nous avons bien reçu votre demande de partenariat',
            'intro' => 'Nous avons bien reçu la demande de partenariat de « :organization », envoyée depuis la page « Devenir partenaire » de la :app.',
            'next' => 'Les administrateurs de la plateforme examinent les demandes. Si une décision est prise sur la vôtre, elle sera envoyée à cette adresse ; une demande qui n’est pas examinée expire comme l’indique la politique de confidentialité.',
            'data' => 'Les informations de votre demande servent uniquement à l’examiner et à vous contacter à son sujet ; elles sont conservées comme l’indique la politique de confidentialité.',
            'withdraw' => 'Tant que votre demande est en attente d’examen, vous pouvez la retirer avec le bouton ci-dessous. Ce lien est personnel : ne le partagez pas.',
            'withdraw_action' => 'Retirer ma demande',
            'withdraw_expiry' => 'Durée de validité de ce lien, en jours : :days. Une fois ce lien expiré, vous pouvez encore demander le retrait par les coordonnées de contact indiquées dans la politique de confidentialité.',
            'ignore' => 'Si vous n’avez pas envoyé cette demande, ignorez cet e-mail ou retirez la demande avec le lien ci-dessus.',
        ],

        'new' => [
            'subject' => 'Nouvelle demande de partenariat : :organization',
            'intro' => '« :organization » (:type) a envoyé une demande de partenariat depuis le formulaire public.',
            'interests' => 'Contributions envisagées : :interests',
            'action' => 'Examiner les demandes',
            'outro' => 'Les coordonnées du contact sont affichées uniquement dans le panneau d’administration.',
        ],
    ],

    'notifications' => [
        'new' => [
            'title' => 'Nouvelle demande de partenariat',
            'body' => '« :organization » souhaite devenir partenaire.',
            'action' => 'Examiner',
        ],
    ],

];
