<?php

/*
 * Admin strings of the public site's content library (Phase 3, T3): section settings of the testimonials, partners,
 * team, media mentions and FAQ sections, and the site images, FAQ, testimonials, team and media mentions resources.
 */

return [
    'common' => [
        'more_actions' => 'More actions',
        'translations_help' => 'Arabic is required. French and English are optional: the public site shows Arabic where a translation is missing.',
        'markdown_help' => 'Limited Markdown: **bold**, *italic*, lists and links. HTML is removed.',
        'sort_order_help' => 'Smaller numbers come first. You can also drag rows in the list.',
        'image_help' => 'JPEG, PNG or WebP (no SVG), up to :size MB. The public site shows re-encoded copies without location or camera data.',
    ],

    'sections' => [
        'eyebrow' => 'Eyebrow (short line above the heading)',
        'testimonials' => [
            'audiences' => 'Audiences shown',
            'audiences_help' => 'None ticked: every audience.',
            'limit' => 'Maximum number of testimonials',
            'show_consent_note' => 'Show the note on consent',
        ],
        'partners' => [
            'tiers' => 'Partner tiers shown',
            'tiers_help' => 'None ticked: every tier. Organisations without a tier are always shown last. An organisation appears once “Shown publicly” is on in its record.',
            'show_agreements' => 'Show signed agreements',
            'show_become_partner' => 'Show the “Become a partner” link',
        ],
        'team' => [
            'groups' => 'Groups shown',
            'groups_help' => 'None ticked: every group. Only published members appear.',
        ],
        'media_mentions' => [
            'limit' => 'Maximum number of mentions (latest first)',
        ],
        'faq' => [
            'categories' => 'Categories shown',
            'categories_help' => 'None ticked: every category.',
            'show_more_link' => 'Show the link to the contact page',
        ],
    ],

    'site_images' => [
        'subheading' => 'Every image of the public site can be replaced here. Until an image is uploaded, the default artwork is shown.',
        'sections' => [
            'image' => 'Image',
            'alt' => 'Alternative text',
        ],
        'fields' => [
            'key' => 'Key',
            'group' => 'Group',
            'preview' => 'Preview',
            'default' => 'Default artwork',
            'image' => 'Uploaded image',
            'image_help' => 'JPEG, PNG or WebP (no SVG), up to :size MB. The original stays private; the public site shows re-encoded copies without location or camera data.',
            'dimensions' => 'Recommended size: :width × :height pixels.',
            'alt' => 'Alternative text',
            'alt_help' => 'Describe the image for people who cannot see it. Required in Arabic once an image is uploaded; leave it empty for a purely decorative image.',
            'alt_attribute' => 'alternative text (:locale)',
            'no_alt' => 'No alternative text',
            'customized' => 'Uploaded image',
        ],
        'groups' => [
            'placeholder' => 'Illustrations',
            'hero' => 'Homepage hero',
            'app' => 'App screens',
            'feature' => 'Feature tour',
            'how_it_works' => 'How it works',
            'contact' => 'Contact',
            'about' => 'About',
            'install' => 'Installation guide',
            'og' => 'Social sharing',
        ],
        'actions' => [
            'reset' => [
                'label' => 'Reset to default',
                'modal_heading' => 'Reset this image?',
                'modal_description' => 'The uploaded image is deleted and the default artwork is shown again.',
                'submit' => 'Reset',
                'success' => 'The default artwork is shown again.',
            ],
        ],
        'empty_state' => [
            'heading' => 'No site image yet',
            'description' => 'Site images are created by the public site seeder.',
        ],
    ],

    'faq' => [
        'sections' => [
            'classification' => 'Category and publication',
            'translations' => 'Question and answer',
        ],
        'empty_state' => [
            'heading' => 'No question yet',
            'description' => 'Add the questions visitors ask most often.',
        ],
    ],

    'testimonials' => [
        'sections' => [
            'testimonial' => 'Testimonial',
            'translations' => 'Author and quote',
            'translations_help' => 'Arabic is required. Write the author’s name in Arabic, and its Latin spelling in French and English.',
            'media' => 'Photo and video',
            'consent' => 'Consent (Law 18-07)',
            'consent_help' => 'A testimonial is published only once consent is recorded. The photo needs photo consent and the video needs video consent.',
            'publication' => 'Publication',
        ],
        'fields' => [
            'consent' => 'Consent recorded',
            'organization_help' => 'For a partner’s testimonial: the partner organisation.',
            'author_role_help' => 'For example: master’s student, faculty or organisation.',
            'context_help' => 'What the person took part in.',
            'photo_help' => 'Shown only with photo consent. JPEG, PNG or WebP (no SVG), up to :size MB; the public site shows re-encoded copies without location data.',
            'video_help' => 'A YouTube address. Shown only with video consent, and loaded only when the visitor clicks.',
            'consent_given_at_help' => 'Date on which the person agreed to the publication.',
            'consent_photo_help' => 'The person agreed to the publication of their photo.',
            'consent_video_help' => 'The person agreed to the publication of their video.',
            'consent_note_help' => 'How and in what form consent was given. Never shown publicly.',
            'consent_document_help' => 'The signed consent form (PDF, JPEG or PNG, up to :size MB). Kept private; only authorised administrators can see and download it.',
            'status_help' => 'The status changes through the review actions.',
            'is_featured_help' => 'Featured testimonials are shown first.',
        ],
        'actions' => [
            'approve' => [
                'label' => 'Approve',
                'modal_heading' => 'Approve this testimonial?',
                'modal_description' => 'It will appear on the public site with the content and media its author agreed to.',
                'submit' => 'Approve',
                'success' => 'The testimonial is approved.',
            ],
            'reject' => [
                'label' => 'Reject',
                'modal_heading' => 'Reject this testimonial?',
                'reason' => 'Reason',
                'reason_help' => 'Kept with the testimonial for the team; never shown publicly.',
                'submit' => 'Reject',
                'success' => 'The testimonial is rejected.',
            ],
            'archive' => [
                'label' => 'Archive',
                'modal_heading' => 'Archive this testimonial?',
                'modal_description' => 'It will no longer appear on the public site. You can approve it again later.',
                'submit' => 'Archive',
                'success' => 'The testimonial is archived.',
            ],
            'withdraw_consent' => [
                'label' => 'Withdraw consent',
                'modal_heading' => 'Record the withdrawal of consent?',
                'modal_description' => 'The consent is cleared, the photo and the consent document are deleted for good and the testimonial is archived. This cannot be undone.',
                'submit' => 'Withdraw consent',
                'success' => 'Consent withdrawn: the testimonial is archived and its files are deleted.',
            ],
            'download_consent' => [
                'label' => 'Download the consent document',
            ],
        ],
        'returned_to_pending' => 'The approved testimonial was changed: it is pending again until it is approved.',
        'empty_state' => [
            'heading' => 'No testimonial yet',
            'description' => 'Add testimonials with their authors’ consent, then approve them.',
        ],
    ],

    'team' => [
        'sections' => [
            'identity' => 'Identity',
            'translations' => 'Role and bio',
            'photo' => 'Photo',
            'photo_help' => 'A photo can be added only once photo consent is recorded. Clearing the consent date deletes the photo.',
            'publication' => 'Publication',
        ],
        'fields' => [
            'name_latin_help' => 'The Latin spelling, as on official documents.',
            'role' => 'Role in the programme',
            'photo_consent_help' => 'Date on which the person agreed to the publication of their photo.',
            'is_published_help' => 'Unpublished members never appear on the public site.',
        ],
        'actions' => [
            'withdraw_consent' => [
                'label' => 'Withdraw consent',
                'modal_heading' => 'Record the withdrawal of consent?',
                'modal_description' => 'The photo consent is cleared, the photo is deleted for good and the member is unpublished. This cannot be undone.',
                'submit' => 'Withdraw consent',
                'success' => 'Consent withdrawn: the photo is deleted and the member is unpublished.',
            ],
        ],
        'empty_state' => [
            'heading' => 'No team member yet',
            'description' => 'Add the members of the team and the university coordinators, then publish them.',
        ],
    ],

    'media_mentions' => [
        'sections' => [
            'piece' => 'Article or programme',
            'translations' => 'Outlet and headline',
            'logo' => 'Outlet logo',
        ],
        'fields' => [
            'language_help' => 'Language of the article or programme.',
            'url_help' => 'Full address starting with https://. Leave empty when the piece is not online.',
            'undated' => 'Undated',
        ],
        'empty_state' => [
            'heading' => 'No media mention yet',
            'description' => 'Add the articles and programmes about the programme.',
        ],
    ],
];
