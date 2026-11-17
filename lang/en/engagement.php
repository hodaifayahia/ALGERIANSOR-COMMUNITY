<?php

/*
 * Public engagement (Phase 3 contract §8, T5): contact form, newsletter double opt-in, their e-mails and admin
 * notifications, the contact messages and newsletter subscribers resources, and the labels of the engagement
 * section forms. Public copy comes from the owner-approved landing copy.
 */

return [

    'errors' => [
        'rate_limited' => 'Too many attempts. Please try again shortly.',
    ],

    'contact' => [
        'success' => 'Your message has arrived; we will reply by email.',
        'validation' => [
            'consent' => 'Your consent is needed to send the message.',
        ],
    ],

    'newsletter' => [
        'success' => 'Check your inbox: we have sent you a link to confirm your subscription. You will not receive any newsletter until you confirm.',
        'validation' => [
            'email' => 'Enter a valid email address.',
            'consent' => 'Your consent is needed to complete the subscription.',
        ],
        'mail' => [
            'subject' => 'Confirm your subscription to the Algerian Social Responsibility newsletter',
            'greeting' => 'Hello,',
            'intro' => 'We received a request to subscribe this address to the newsletter of the Algerian Social Responsibility programme at the University of Ghardaïa.',
            'action_intro' => 'To confirm your subscription, select the button below:',
            'button' => 'Confirm my subscription',
            'expiry' => 'This link expires in :hours hours.',
            'ignore' => 'If you did not ask for this, ignore this email: your address will not be added to any list and will be deleted automatically.',
            'why' => 'You are receiving this email because your address was entered in the subscription form on the platform’s website.',
            'unsubscribe' => 'You can withdraw your consent at any time with the link below: your address is then erased straight away, even if you have not confirmed your subscription.',
            'unsubscribe_link' => 'Unsubscribe and erase my address',
            'signature' => 'The Algerian Social Responsibility programme team',
        ],
    ],

    'notifications' => [
        'new_contact' => [
            'title' => 'New contact message',
            'body' => ':name wrote about “:category”.',
            'action' => 'Open the message',
        ],
    ],

    'admin' => [
        'common' => [
            'not_set' => 'Not set',
            'more_actions' => 'More actions',
            'status' => 'Status',
        ],

        'contact_messages' => [
            'navigation_badge' => 'New messages',
            'search_placeholder' => 'Search by name, email or subject',
            'empty_state' => [
                'heading' => 'No contact messages',
                'description' => 'Messages sent through the contact form of the public site appear here.',
            ],
            'sections' => [
                'message' => 'Message',
                'sender' => 'Sender',
                'handling' => 'Handling',
                'consent' => 'Consent',
            ],
            'fields' => [
                'name' => 'Name',
                'received_at' => 'Received',
                'account' => 'Member account',
                'guest' => 'Sent without signing in',
                'locale' => 'Language of the form',
            ],
            'actions' => [
                'reply' => 'Reply by email',
                'reply_subject' => 'Re: :subject',
                'mark_in_progress' => 'Mark as in progress',
                'mark_answered' => 'Mark as answered',
                'mark_closed' => 'Close',
                'mark_spam' => 'Mark as spam',
                'status_changed' => 'Status updated.',
                'assign_to_me' => 'Assign to me',
                'assigned' => 'The message is assigned to you.',
                'note' => 'Internal note',
                'note_help' => 'Seen by administrators only; never sent to the sender.',
                'note_saved' => 'Note saved.',
            ],
        ],

        'newsletter_subscribers' => [
            'search_placeholder' => 'Search by email address',
            'empty_state' => [
                'heading' => 'No subscribers',
                'description' => 'Addresses subscribed through the newsletter form of the public site appear here.',
            ],
            'sections' => [
                'subscription' => 'Subscription',
                'consent' => 'Consent',
            ],
            'fields' => [
                'account' => 'Member account',
                'locale' => 'Newsletter language',
                'subscribed_at' => 'Subscribed',
            ],
            'export' => [
                'label' => 'Export confirmed (CSV)',
                'modal_heading' => 'Export the confirmed subscribers',
                'modal_description' => 'The file lists only confirmed addresses (email, language, confirmation date, consent version) with each subscriber’s personal unsubscribe link: put that link in every e-mail you send them. Keep the file on a protected device and delete it once used.',
                'submit' => 'Download',
                'filename' => 'newsletter-subscribers',
            ],
        ],
    ],

    'section_forms' => [
        'eyebrow' => 'Eyebrow',
        'newsletter_heading' => 'Newsletter heading',
        'newsletter_intro' => 'Newsletter introduction',
        'social_heading' => 'Social media heading',
        'social_intro' => 'Social media introduction',
        'news_limit' => 'Number of news items',
        'show_latest_video' => 'Show the latest video',
        'show_latest_video_help' => 'The video set in the company profile; it loads from YouTube only after a click.',
        'map_heading' => 'Map heading',
        'press' => 'Press contact',
        'press_help' => 'Shows the press email address instead of the general one, without the map.',
        'categories' => 'Topics offered',
        'categories_help' => 'Leave empty to offer every topic.',
        'source' => 'Placement (for statistics)',
        'source_help' => 'Lower-case Latin letters, digits and underscores, for example: about_page.',
    ],

];
