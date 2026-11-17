<?php

/*
| Newsletter sending (Phase 8, ADR P8-G): the admin resource of issues and the issue e-mail.
*/

return [

    'placeholder' => [
        'heading' => 'L’envoi de la lettre d’information est en préparation',
        'description' => 'Cette page sera bientôt disponible.',
    ],

    'form' => [
        'sections' => [
            'compose' => 'Rédaction',
            'log' => 'Journal d’envoi',
            'content' => 'Contenu',
        ],
        'locale_help' => 'Le numéro est envoyé uniquement aux abonnés confirmés de cette langue.',
        'sent_by' => 'Envoyé par',
    ],

    'actions' => [
        'send_test' => 'M’envoyer un test',
        'send_test_done' => 'Le test a été envoyé à :email.',
        'send_now' => 'Envoyer maintenant',
        'send_now_heading' => 'Envoyer le numéro aux abonnés',
        'send_now_confirm' => 'Ce numéro sera envoyé une seule fois à :count abonnés confirmés en :locale. Cette action est irréversible.',
        'send_started' => 'L’envoi à :count abonnés a commencé.',
    ],

    'mail' => [
        'unsubscribe_line' => 'Vous recevez ce message parce que vous êtes abonné à la lettre d’information.',
        'unsubscribe_link' => 'Se désabonner',
        'test_notice' => 'Ceci est un envoi de test, il n’a pas été envoyé aux abonnés.',
        'test_subject' => '[Test] :subject',
    ],

    'errors' => [
        'already_sent' => 'Ce numéro a déjà été envoyé.',
        'no_recipients' => 'Aucun abonné confirmé dans cette langue.',
        'rate_limited' => 'Vous avez atteint la limite d’envois, réessayez plus tard.',
        'not_allowed' => 'Vous ne pouvez pas envoyer ce numéro.',
    ],

];
