<?php

/*
| Newsletter sending (Phase 8, ADR P8-G): the admin resource of issues and the issue e-mail.
*/

return [

    'placeholder' => [
        'heading' => 'Newsletter sending is being prepared',
        'description' => 'This page will be available soon.',
    ],

    'form' => [
        'sections' => [
            'compose' => 'Compose',
            'log' => 'Send log',
            'content' => 'Content',
        ],
        'locale_help' => 'The issue is sent only to the confirmed subscribers of this language.',
        'sent_by' => 'Sent by',
    ],

    'actions' => [
        'send_test' => 'Send me a test',
        'send_test_done' => 'The test was sent to :email.',
        'send_now' => 'Send now',
        'send_now_heading' => 'Send the issue to subscribers',
        'send_now_confirm' => 'This issue will be sent once to :count confirmed subscribers in :locale. This cannot be undone.',
        'send_started' => 'Sending to :count subscribers has started.',
    ],

    'mail' => [
        'unsubscribe_line' => 'You receive this e-mail because you subscribed to the newsletter.',
        'unsubscribe_link' => 'Unsubscribe',
        'test_notice' => 'This is a test copy; it was not sent to subscribers.',
        'test_subject' => '[Test] :subject',
    ],

    'errors' => [
        'already_sent' => 'This issue has already been sent.',
        'no_recipients' => 'There are no confirmed subscribers in this language.',
        'rate_limited' => 'You have reached the sending limit, try again later.',
        'not_allowed' => 'You cannot send this issue.',
    ],

];
