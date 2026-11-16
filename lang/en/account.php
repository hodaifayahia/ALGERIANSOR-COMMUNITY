<?php

/*
|--------------------------------------------------------------------------
| Accounts: sign-in, registration, e-mails and the security page
|--------------------------------------------------------------------------
|
| Server-side strings of the authentication module (B2). The Inertia pages
| keep their own strings in resources/js/i18n/locales/{ar,fr,en}.json.
|
*/

return [

    'login' => [
        'suspended' => 'Your account is suspended, so you cannot sign in for now. If you have questions, contact the programme team.',
        'rejected' => 'Your request to join the platform was not approved, so you cannot sign in. If you have questions, contact the programme team.',
        'unavailable' => 'This account is no longer available. If you think this is a mistake, contact the programme team.',
    ],

    'throttle' => [
        'login' => 'Too many sign-in attempts. Try again in :seconds seconds.',
        'two_factor' => 'Too many verification attempts. Try again in :seconds seconds.',
        'registration' => 'Too many sign-ups from this connection. Try again in :seconds seconds.',
        'password_reset' => 'Too many password reset requests. Try again in :seconds seconds.',
        'password_confirmation' => 'Too many password confirmation attempts. Try again in :seconds seconds.',
    ],

    'register' => [
        'closed' => 'Registration is closed for now. Follow the programme announcements to find out when it reopens.',

        'fields' => [
            'name_ar' => 'full name in Arabic',
            'name' => 'full name in Latin letters',
            'email' => 'email address',
            'password' => 'password',
            'password_confirmation' => 'password confirmation',
            'institution_id' => 'university',
            'member_type' => 'role at the university',
            'faculty_id' => 'faculty',
            'department_id' => 'department',
            'level' => 'study level',
            'student_id' => 'student number',
            'employee_id' => 'staff number',
            'phone' => 'phone number',
            'causes' => 'causes you care about',
            'cause' => 'cause',
            'skills' => 'skills',
            'skill' => 'skill',
            'privacy_consent' => 'privacy policy consent',
            'terms' => 'terms of use acceptance',
        ],

        'validation' => [
            'name_ar_script' => 'Write your full name in Arabic letters.',
            'name_latin_script' => 'Write your full name in Latin letters, as it appears on your official documents.',
            'email_domain' => 'Registration at :institution is limited to its university email addresses (:domains).',
            'email_taken' => 'An account already uses this email address. Sign in or reset your password.',
            'institution_required' => 'Choose your university.',
            'institution_unavailable' => 'Choose one of the universities that currently accept registrations.',
            'faculty_unavailable' => 'Choose a faculty of the selected university.',
            'department_mismatch' => 'Choose a department of the selected faculty.',
            'level_required' => 'Choose your study level.',
            'student_id_required' => 'Students must enter their student number.',
            'student_id_format' => 'Invalid student number: use digits and Latin letters only.',
            'student_id_taken' => 'This student number is already used by another account.',
            'employee_id_format' => 'Invalid staff number: use digits and Latin letters only.',
            'employee_id_taken' => 'This staff number is already used by another account.',
            'phone_format' => 'Enter a valid Algerian mobile number, for example 0661234567.',
            'causes_max' => 'You can choose up to :max causes.',
            'skills_max' => 'You can add up to :max skills.',
            'privacy_consent_required' => 'You must accept the privacy policy to create your account.',
            'terms_required' => 'You must accept the terms of use to create your account.',
        ],
    ],

    'verify' => [
        'verified' => 'Your email address is confirmed.',
    ],

    'mail' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'Kind regards, the :site team',
        'footer' => 'You are receiving this email because your address is registered on :site.',
        'rights' => 'All rights reserved.',

        'verify' => [
            'subject' => 'Confirm your email address on :site',
            'intro' => 'Thank you for joining the Algerian Social Responsibility Platform. To activate your account, confirm that this email address belongs to you.',
            'action' => 'Confirm my email address',
            'expiry' => 'This link expires in :count minutes.',
            'ignore' => 'If you did not create an account on the platform, you can ignore this email.',
        ],

        'email_change' => [
            'subject' => 'Confirm your new email address on :site',
            'greeting' => 'Hello,',
            'intro' => 'You asked to use this address for your account on the platform. Confirm it to finish the change: until then, your account keeps its current address.',
            'action' => 'Confirm my new email address',
            'ignore' => 'If you did not ask for this change, you can ignore this email: nothing will change.',
        ],

        'reset' => [
            'subject' => 'Reset your password on :site',
            'intro' => 'We received a request to reset the password of your account.',
            'action' => 'Choose a new password',
            'expiry' => 'This link expires in :count minutes.',
            'ignore' => 'If you did not request a password reset, no action is needed: your current password stays the same.',
        ],

        'new_member' => [
            'subject' => 'New membership request awaiting your approval: :name',
            'intro' => ':name (:email) signed up on the platform as “:member_type” and is waiting for your approval.',
            'institution' => 'University: :institution',
            'faculty' => 'Faculty: :faculty',
            'department' => 'Department: :department',
            'action' => 'Review the request',
            'outro' => 'The account holder cannot use their space until the request is approved.',
        ],
    ],

    'notifications' => [
        'new_member' => [
            'title' => 'New membership request awaiting approval',
            'body' => ':name (“:member_type”, :institution) is waiting for you to approve their account.',
            'action' => 'Review',
        ],
    ],

    'security' => [
        'subheading' => 'Protect your account with an extra verification step when you sign in.',

        'two_factor' => [
            'heading' => 'Two-factor authentication',
            'description' => 'Once enabled, every sign-in asks for a six-digit code from an authenticator app on your phone, in addition to your password.',
            'apps' => 'Suggested apps: Google Authenticator, Microsoft Authenticator, Aegis or 2FAS.',

            'status' => [
                'label' => 'Status',
                'enabled' => 'Enabled',
                'pending' => 'Awaiting confirmation',
                'disabled' => 'Disabled',
            ],

            'state' => [
                'enabled' => 'Two-factor authentication is enabled on your account.',
                'pending' => 'Scan the QR code with your authenticator app, then confirm with the code it shows.',
                'disabled' => 'Two-factor authentication is not enabled on your account yet.',
            ],

            'required' => [
                'badge' => 'Required for administrators',
                'heading' => 'Two-factor authentication is required for administrator accounts.',
                'description' => 'Administrator accounts have wide access to member data, so the admin panel stays locked until two-factor authentication is enabled and confirmed.',
            ],

            'recommended' => 'Two-factor authentication is optional for your account, but strongly recommended.',

            'setup' => [
                'heading' => 'Set up your authenticator app',
                'step_scan' => 'Scan this QR code with the authenticator app on your phone.',
                'step_key' => 'If you cannot scan it, enter the setup key manually in the app.',
                'step_confirm' => 'Enter the six-digit code shown by the app to confirm the setup.',
                'qr_label' => 'Two-factor authentication setup QR code',
                'key_label' => 'Setup key',
            ],

            'recovery' => [
                'heading' => 'Recovery codes',
                'description' => 'If you lose your phone, sign in with one of these codes. Each code works only once.',
                'warning' => 'Store these codes somewhere safe, such as a password manager. They are only shown again after you enter your password.',
                'hidden' => 'Your recovery codes are hidden to protect your account. Show them when needed after entering your password.',
                'list_label' => 'Recovery codes list',
            ],

            'copy' => 'Copy',
            'copied' => 'Copied',
            'copy_key' => 'Copy key',
            'copy_codes' => 'Copy codes',

            'actions' => [
                'enable' => 'Enable two-factor authentication',
                'confirm' => 'Confirm activation',
                'cancel' => 'Cancel setup',
                'disable' => 'Disable two-factor authentication',
                'show_codes' => 'Show recovery codes',
                'regenerate' => 'Generate new codes',
                'hide_codes' => 'I have saved the codes',
            ],

            'modals' => [
                'enable' => [
                    'heading' => 'Enable two-factor authentication',
                    'description' => 'Enter your current password to continue.',
                ],
                'confirm' => [
                    'heading' => 'Confirm two-factor authentication',
                    'description' => 'Enter the six-digit code your authenticator app is showing now.',
                ],
                'cancel' => [
                    'heading' => 'Cancel two-factor authentication setup?',
                    'description' => 'The current setup key will be deleted, so you will need to scan a new QR code to enable it later.',
                ],
                'disable' => [
                    'heading' => 'Disable two-factor authentication?',
                    'description' => 'Your account will be protected by your password only. Enter your current password to confirm.',
                    'required_warning' => 'This is an administrator account: you will have to enable two-factor authentication again before returning to the admin panel.',
                ],
                'show_codes' => [
                    'heading' => 'Show recovery codes',
                    'description' => 'Enter your current password to show your recovery codes.',
                ],
                'regenerate' => [
                    'heading' => 'Generate new recovery codes?',
                    'description' => 'Your previous codes will stop working immediately. Enter your current password to confirm.',
                ],
            ],

            'fields' => [
                'password' => 'Current password',
                'code' => 'Verification code',
            ],

            'invalid_code' => 'This verification code is wrong or has expired. Enter the code currently shown in the app.',

            'notifications' => [
                'enabled' => 'Scan the QR code with your authenticator app, then confirm the activation.',
                'confirmed' => 'Two-factor authentication is now enabled on your account.',
                'cancelled' => 'Two-factor authentication setup was cancelled.',
                'disabled' => 'Two-factor authentication was disabled.',
                'regenerated' => 'New recovery codes were generated.',
            ],
        ],
    ],

];
