<?php

/*
| Partner portal (ADR-044): partner organisations and applications in the admin panel, the review e-mails,
| the single-use invitation and the partner panel. Platform mechanics only (contract §7.7): no claim about the
| company, no number, no date and no promise.
*/

return [

    'common' => [
        'not_set' => 'Not set',
        'no_logo' => 'No logo yet',
        'more_actions' => 'More actions',
    ],

    'errors' => [
        'refused_title' => 'Action not possible',
        'not_pending' => 'This application is no longer pending: it has already been decided, withdrawn or deleted.',
        'email_taken' => 'The contact’s e-mail address is already used by another account on the platform, so the partner account cannot be created with it. Correct the address in the application or contact the account holder before approving it.',
        'reason_required' => 'A reason for the rejection is required.',
        'invitation_not_resendable' => 'The invitation cannot be resent: the application must be approved and the partner account active and never signed in.',
    ],

    'organizations' => [
        'sections' => [
            'classification' => 'Classification and publication',
            'translations' => 'Name and description',
            'translations_help' => 'The Arabic name is required; French and English are optional (the Arabic text is shown when a translation is missing).',
            'contact' => 'Contact details',
            'social' => 'Social media',
            'social_help' => 'Secure links starting with https, one link per network.',
            'logo' => 'Logo',
        ],
        'fields' => [
            'name' => 'Organisation name',
            'no_tier' => 'No display tier',
            'tier_help' => 'Optional: the display tier places the organisation in the partner list once it is published on the public site.',
            'is_active_help' => 'While the organisation is inactive, its partner account cannot open its space.',
            'is_public_help' => 'The organisation appears on the public site only when it is active and this option is on.',
            'email' => 'Organisation e-mail',
            'email_help' => 'A generic contact address, not a personal one.',
            'phone_help' => 'International and landline numbers are accepted.',
            'logo_help' => 'A JPEG, PNG or WebP image, maximum size in MB: :size. The original is kept in private storage; only a re-encoded copy is published.',
            'members_count' => 'Accounts',
        ],
        'social' => [
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'linkedin' => 'LinkedIn',
            'x' => 'X',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
        ],
        'validation' => [
            'https' => 'The link must start with https.',
        ],
        'delete_description' => 'The organisation is moved to the trash and its partner account loses access to its space until it is restored.',
        'force_delete_description' => 'The organisation and its logo are deleted for good; the partner account is left without an organisation. This cannot be undone.',
        'empty_state' => [
            'heading' => 'No partner organisations yet',
            'description' => 'A partner organisation is created when a partner application is approved; it can also be added by hand.',
        ],
        'members' => [
            'title' => 'Partner accounts',
            'role' => 'Role in the organisation',
            'never_signed_in' => 'Never signed in',
            'empty_heading' => 'No account is linked to this organisation',
            'empty_description' => 'The partner account is created when the partner application is approved.',
        ],
    ],

    'applications' => [
        'navigation_badge' => 'Pending partner applications',
        'search_placeholder' => 'Search by organisation, contact name or e-mail',
        'tabs' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'all' => 'All',
        ],
        'sections' => [
            'organization' => 'Organisation',
            'contact' => 'Contact person',
            'review' => 'Review',
            'consent' => 'Consent',
            'request' => 'Request',
        ],
        'fields' => [
            'submitted_at' => 'Submitted',
            'partner_account' => 'Partner account',
            'locale' => 'Application language',
            'no_message' => 'No message',
            'account_never_signed_in' => ':email, never signed in',
            'account_accepted_never_signed_in' => ':email, invitation accepted, never signed in',
            'account_last_sign_in' => ':email, last sign-in: :date',
        ],
        'validation' => [
            'arabic_name' => 'Write the name in Arabic script.',
            'email_pending' => 'Another pending application already uses this e-mail address.',
        ],
        'actions' => [
            'approve' => [
                'label' => 'Approve',
                'modal_heading' => 'Approve the partner application: :organization',
                'modal_description' => 'Approving creates the partner organisation and a partner account without a password; the contact receives a single-use invitation link to confirm the address and choose a password.',
                'name' => 'Organisation name (:language)',
                'submit' => 'Approve and send the invitation',
                'success' => 'Application approved, invitation sent to the contact.',
            ],
            'reject' => [
                'label' => 'Reject',
                'modal_heading' => 'Reject the partner application: :organization',
                'modal_description' => 'The reason is e-mailed to the contact; the application is then erased at the end of its retention period.',
                'reason' => 'Reason for the rejection',
                'reason_help' => 'The applicant reads this text as written: keep it clear and courteous.',
                'submit' => 'Reject the application',
                'success' => 'Application rejected, reason sent to the contact.',
            ],
            'resend' => [
                'label' => 'Resend the invitation',
                'modal_heading' => 'Resend the invitation link',
                'modal_description' => 'A new invitation link will be sent to :email; every link sent before will stop working.',
                'submit' => 'Send a new link',
                'success' => 'New invitation link sent.',
            ],
        ],
        'empty_state' => [
            'heading' => 'No partner applications here',
            'description' => 'Applications arrive through the “Become a partner” form of the public site.',
        ],
    ],

    'widgets' => [
        'pending' => [
            'heading' => 'Pending partner applications',
            'description' => 'Applications awaiting a decision, oldest first.',
            'waiting_since' => 'Waiting since',
            'open' => 'Open the application',
            'empty_heading' => 'No partner application awaits a decision',
            'empty_description' => 'New applications from the “Become a partner” form will appear here.',
        ],
    ],

    'mail' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        'approved' => [
            'subject' => 'Your partner application on :app was approved',
            'line' => 'The platform administrators reviewed and approved the partner application submitted on behalf of “:organization”.',
            'account' => 'A partner account was created for you with this e-mail address. Open the link below to confirm your address and choose your password, then sign in to the partner space to complete your organisation’s profile.',
            'action' => 'Activate my partner account',
            'expiry' => 'This link is valid for a limited time (number of days: :days).',
            'single_use' => 'The link works only once. If it has expired, ask the platform administration for a new invitation, or use “Forgot password” if you have already chosen your password.',
        ],
        'rejected' => [
            'subject' => 'Your partner application on :app',
            'line' => 'The platform administrators reviewed the partner application submitted on behalf of “:organization” and could not approve it.',
            'reason' => 'Reason: :reason',
            'retention' => 'The data of your application will be erased for good at the end of the retention period (number of days from the decision: :days).',
        ],
    ],

    'dashboard' => [
        'title' => 'Welcome, :organization',
        'subheading' => 'Your partner organisation’s space on the platform.',
        'welcome' => [
            'heading' => 'Your organisation on the platform',
            'description' => 'What the platform administrators decide about your organisation’s visibility.',
            'logo_alt' => ':organization logo',
            'public_listing' => 'Visibility on the public site',
            'public_yes' => 'Your organisation is listed among the partners on the public site.',
            'public_no' => 'Your organisation is not shown on the public site for now; the platform administrators decide this.',
            'edit' => 'Edit the organisation profile',
        ],
        'completeness' => [
            'heading' => 'Profile completeness',
            'description' => 'A complete profile presents your organisation more clearly once it is published.',
            'ring_label' => 'Completeness of the organisation profile',
            'ring_caption' => ':done of :total',
            'complete' => 'Complete',
            'status' => [
                'done' => 'done',
                'pending' => 'to do',
                'optional' => 'Optional',
            ],
            'items' => [
                'logo' => [
                    'label' => 'Logo',
                    'description' => 'A JPEG, PNG or WebP image.',
                ],
                'description' => [
                    'label' => 'Arabic description',
                    'description' => 'A short paragraph presenting the organisation’s activity.',
                ],
                'website' => [
                    'label' => 'Website',
                    'description' => 'The address of the organisation’s official website.',
                ],
                'email' => [
                    'label' => 'Organisation e-mail',
                    'description' => 'A generic contact address.',
                ],
            ],
        ],
        'coming_next' => [
            'heading' => 'Coming to the partner space',
            'description' => 'Features the platform will add for partners in a later version.',
            'badge' => 'Later version',
            'items' => [
                'opportunities' => [
                    'title' => 'Post opportunities',
                    'description' => 'Post internship, volunteering and job offers for platform members.',
                ],
                'volunteering' => [
                    'title' => 'Confirm volunteer hours',
                    'description' => 'Confirm the hours volunteers spend with your organisation.',
                ],
                'events' => [
                    'title' => 'Sponsor events',
                    'description' => 'Support events and challenges organised on the platform.',
                ],
                'impact' => [
                    'title' => 'Impact report',
                    'description' => 'Follow the results of your organisation’s contributions on the platform.',
                ],
            ],
        ],
    ],

    'profile' => [
        'navigation' => 'Organisation profile',
        'title' => 'Organisation profile',
        'subheading' => 'The information that presents your organisation on the platform.',
        'save' => 'Save changes',
        'saved' => 'Organisation profile saved.',
        'sections' => [
            'status' => 'Decided by the platform administrators',
            'status_help' => 'This information cannot be changed here; contact the platform administration to change it.',
            'logo_help' => 'The original file is kept in private storage; only a re-encoded copy is published.',
        ],
    ],

];
