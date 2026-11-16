<?php

return [

    'heading' => 'Your personal data',
    'subheading' => 'Review your consents, download a copy of your data or delete your account, in line with Law 18-07 on the protection of individuals in the processing of personal data.',

    'consents' => [
        'heading' => 'Your consents',
        'description' => 'You accepted these documents when you created your account.',
        'privacy_policy' => 'Privacy policy',
        'terms' => 'Terms of use',
        'version' => 'Document version',
        'not_recorded' => 'Not recorded',
        'description_missing' => 'No consent has been recorded for your account yet. Please read the privacy policy and the terms of use, then accept them below.',
        'accept' => [
            'action' => 'Accept the documents',
            'modal_heading' => 'Accept the privacy policy and the terms of use',
            'modal_description' => 'Read both documents (they open in a new tab), then confirm that you accept them. The date and the version are recorded with your account.',
            'privacy_label' => 'I have read and accept the :link.',
            'privacy_link' => 'privacy policy',
            'terms_label' => 'I have read and accept the :link.',
            'terms_link' => 'terms of use',
            'required' => 'You must accept this document to continue.',
            'done' => 'Thank you: your consent has been recorded.',
        ],
        'newer_version' => [
            'heading' => 'A newer version is available',
            'description' => 'The privacy policy and terms of use have been updated since you accepted them (current version: :version).',
        ],
    ],

    'export' => [
        'heading' => 'Download my data',
        'description' => 'Get a copy of everything the platform stores about you in a single file.',
        'action' => 'Download my data',
        'format' => 'A UTF-8 encoded JSON file.',
        'file_notice' => 'A copy of your personal data held by the Algerian Social Responsibility Platform (Law 18-07). Keep this file somewhere safe.',
        'includes' => [
            'account' => 'Your account: names, email address, language and account dates',
            'profile' => 'Your academic profile: faculty, department, level, identifiers, phone, bio and skills',
            'interests' => 'The causes you chose and the roles you hold',
            'consents' => 'Your consents and their dates',
            'activity' => 'The activity log of your account, with the reasons given for decisions about it',
            'notifications' => 'The notifications you received: their dates, and the text of those about your account',
            'excluded' => 'The file never contains your password, security codes or other members’ data',
        ],
    ],

    'delete' => [
        'heading' => 'Delete my account',
        'description' => 'Deletion becomes permanent once the restore period is over. Read what will happen before you continue.',
        'action' => 'Delete my account',
        'steps' => [
            'signed_out' => 'You are signed out of all your devices at once, and the access tokens of your account are revoked.',
            'hidden' => 'Your account and profile disappear from the platform, and you can no longer sign in.',
            'erased' => 'Your data, including your photo, is permanently erased after :days days.',
            'restore' => 'Until then, the programme team can restore your account if you ask them to.',
        ],
        'modal' => [
            'heading' => 'Delete your account?',
            'description' => 'You will be signed out at once, and your data will be permanently erased after :days days. To confirm, enter your password and your email address.',
            'confirm' => 'Yes, delete my account',
            'password' => 'Current password',
            'confirmation' => 'Type your email address (:email) to confirm',
            'confirmation_mismatch' => 'The address you typed does not match your account’s email address.',
        ],
        'last_admin' => [
            'title' => 'This account cannot be deleted right now',
            'body' => 'You are the last active administrator of the platform. Appoint another administrator before deleting your account.',
        ],
        'done' => 'Your account has been deleted. Thank you for taking part in the Algerian Social Responsibility programme.',
    ],

    'rights' => [
        'heading' => 'Your rights',
        'description' => 'Law 18-07 grants you the following rights; you can use them from this page or from your profile.',
        'items' => [
            'access' => [
                'title' => 'Right of access',
                'description' => 'Download a full copy of your data at any time.',
            ],
            'rectification' => [
                'title' => 'Right to rectification',
                'description' => 'Correct or update your data from your profile.',
            ],
            'erasure' => [
                'title' => 'Right to erasure',
                'description' => 'Delete your account: your data is erased once the restore period is over.',
            ],
            'objection' => [
                'title' => 'Right to object',
                'description' => 'Choose who sees your profile and share only what you want.',
            ],
        ],
    ],

    'visibility' => [
        'heading' => 'Profile visibility',
        'no_profile' => 'Your academic profile has not been created yet.',
        'change' => 'Change visibility',
    ],

];
