<?php

/*
| Public "Become a partner" form (ADR-044): validation messages, flash messages and the two e-mails of a new
| application. Copy describes platform mechanics only (Phase 2 contract §7.7): no claims about the company, no
| numbers, no commitments or dates.
*/

return [

    'validation' => [
        'contact_name_ar_script' => 'Write the name in Arabic letters, or leave the field empty.',
        'contact_email_pending' => 'An application sent with this e-mail address is already awaiting review.',
        'contact_phone_format' => 'Enter a valid phone number: digits, spaces and an optional leading +.',
        'interests_required' => 'Choose at least one contribution.',
        'interests_invalid' => 'Choose the contributions from the list.',
        'privacy_consent' => 'Your consent is needed to send the application.',
        'terms' => 'Accept the terms of use to send the application.',
        'rate_limited' => 'Too many applications were sent recently from this connection or with this e-mail address. Please try again later.',
        'not_pending' => 'This application has already been reviewed or withdrawn, so it can no longer be withdrawn.',
    ],

    'flash' => [
        'submitted' => 'Your partnership application has been sent.',
        'withdrawn' => 'Your partnership application has been withdrawn.',
    ],

    'mail' => [
        'greeting' => 'Hello :name,',
        'greeting_generic' => 'Hello,',
        'salutation' => 'The team of the :app',

        'received' => [
            'subject' => 'We have received your partnership application',
            'intro' => 'We have received the partnership application of “:organization”, sent from the “Become a partner” page of the :app.',
            'next' => 'The platform administrators review the applications. If a decision is made on yours, it will be sent to this address; an application that is not reviewed expires as the privacy policy describes.',
            'data' => 'The details of your application are used only to review it and to contact you about it, and they are kept as the privacy policy describes.',
            'withdraw' => 'While your application is awaiting review, you can withdraw it with the button below. This link is personal: do not share it.',
            'withdraw_action' => 'Withdraw my application',
            'withdraw_expiry' => 'Validity of this link in days: :days. Once it has expired, you can still ask for the withdrawal through the contact details given in the privacy policy.',
            'ignore' => 'If you did not send this application, you can ignore this e-mail or withdraw the application with the link above.',
        ],

        'new' => [
            'subject' => 'New partnership application: :organization',
            'intro' => '“:organization” (:type) has sent a partnership application from the public form.',
            'interests' => 'Intended contributions: :interests',
            'action' => 'Review the applications',
            'outro' => 'The contact details are shown in the administration panel only.',
        ],
    ],

    'notifications' => [
        'new' => [
            'title' => 'New partnership application',
            'body' => '“:organization” has applied to become a partner.',
            'action' => 'Review',
        ],
    ],

];
