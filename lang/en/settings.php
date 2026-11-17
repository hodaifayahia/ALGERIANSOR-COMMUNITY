<?php

return [

    /*
    | Names of the settings groups (App\Settings\*::group()), e.g. to label `settings` activity log entries.
    */
    'groups' => [
        'general' => 'General settings',
        'branding' => 'Visual identity',
        'homepage' => 'Homepage',
        'registration' => 'Registration',
        'company_profile' => 'Company profile',
        'public_site' => 'Public site',
        'features' => 'Modules',
        'community' => 'Community',
        'messaging' => 'Messaging',
        'projects' => 'Projects and incubation',
    ],

    /*
    | Navigation labels, titles and subheadings of the settings pages.
    */
    'pages' => [
        'general' => [
            'navigation' => 'General settings',
            'title' => 'General settings',
            'subheading' => 'The platform’s name and logo, contact details and social media links.',
        ],
        'branding' => [
            'navigation' => 'Visual identity',
            'title' => 'Visual identity',
            'subheading' => 'The platform’s colours, on the public website and in the three dashboards.',
        ],
        'registration' => [
            'navigation' => 'Registration',
            'title' => 'Registration settings',
            'subheading' => 'Open or close registration on the whole platform. The registration rules are set in each institution.',
        ],
        'features' => [
            'navigation' => 'Modules',
            'title' => 'Platform modules',
            'subheading' => 'Turn the platform’s modules on or off. A module that is off disappears from menus and pages for everyone; its data is kept.',
        ],
        'community' => [
            'navigation' => 'Community',
            'title' => 'Community settings',
            'subheading' => 'The lists of expressions banned from posts and comments, and the number of reports that hides content automatically until it is reviewed. Applies to every institution.',
        ],
        'messaging' => [
            'navigation' => 'Messaging',
            'title' => 'Messaging settings',
            'subheading' => 'The maximum size of message attachments and whether students may write to fellow students. Applies to every institution.',
        ],
        'projects' => [
            'navigation' => 'Projects',
            'title' => 'Project settings',
            'subheading' => 'Team size, rubric weights, project voting and the maximum attachment size. Applies to every institution.',
        ],
    ],

    'projects' => [
        'sections' => [
            'rubric' => 'Rubric weights',
        ],
        'fields' => [
            'max_team_size' => [
                'label' => 'Maximum team size',
                'helper' => 'From 2 to 10 members, the lead included.',
            ],
            'rubric_weights' => [
                'label' => 'Criterion weights',
                'helper' => 'Weight of each criterion, from 0 to 100. A weight of 0 means the criterion is not scored.',
            ],
            'voting_enabled' => [
                'label' => 'Enable project voting',
                'helper' => 'The committee opens a voting window on accepted projects.',
            ],
            'attachment_max_kb' => [
                'label' => 'Maximum attachment size (KB)',
                'helper' => 'From 512 to 20480 KB per file.',
            ],
        ],
    ],

    'messaging' => [
        'fields' => [
            'attachment_max_kb' => [
                'label' => 'Maximum attachment size (KB)',
                'helper' => 'From 512 to 20480 KB per file.',
            ],
            'students_can_message_students' => [
                'label' => 'Allow students to message fellow students',
                'helper' => 'Only a fellow student who shares a space, an event or an initiative.',
            ],
        ],
    ],

    'common' => [
        'translation_attribute' => ':field (:locale)',
    ],

    'notifications' => [
        'saved' => 'Settings saved.',
    ],

    'general' => [
        'sections' => [
            'identity' => [
                'heading' => 'Platform identity',
                'description' => 'Full name, short name and tagline in Arabic, French and English. The Arabic text is required; it is shown in place of any translation left empty.',
            ],
            'contact' => [
                'heading' => 'Contact details',
                'description' => 'Shown in the website footer and on the contact page.',
            ],
            'social' => [
                'heading' => 'Social media',
                'description' => 'Links behind the icons in the website footer. Leave a field empty to hide its icon. Only secure (https) links to each network’s official website are accepted.',
            ],
            'brand_assets' => [
                'heading' => 'Logo and browser icon',
                'description' => 'Public images. Leave a field empty to use the original logo shipped with the platform. A replaced or removed image is deleted from the server once you save.',
            ],
        ],
        'fields' => [
            'site_name' => 'Platform name',
            'site_short_name' => 'Short name',
            'tagline' => 'Tagline',
            'contact_email' => 'Contact e-mail',
            'contact_phone' => 'Phone number',
            'address' => 'Address',
            'logo_light_path' => 'Logo for light backgrounds',
            'logo_dark_path' => 'Logo for dark backgrounds',
            'favicon_path' => 'Browser icon',
        ],
        'helpers' => [
            'contact_phone' => 'Preferably in international format, for example +213 29 00 00 00.',
            'logo_light_path' => 'A PNG, WebP or JPEG image of up to 2 MB. A PNG with a transparent background works best.',
            'logo_dark_path' => 'A light version of the logo, shown in dark mode. Optional.',
            'favicon_path' => 'A square PNG image at least 32 pixels wide (512 × 512 recommended), up to 512 KB.',
        ],
        'social' => [
            'email' => 'E-mail',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'x' => 'X (formerly Twitter)',
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
        ],
        'social_placeholders' => [
            'youtube' => 'https://www.youtube.com/@…',
            'facebook' => 'https://www.facebook.com/…',
            'x' => 'https://x.com/…',
            'instagram' => 'https://www.instagram.com/…',
            'tiktok' => 'https://www.tiktok.com/@…',
        ],
        'validation' => [
            'social_host' => 'Enter a secure (https) link to the official :network website.',
            'asset_path' => 'This file cannot be used here. Upload the image again.',
        ],
    ],

    'branding' => [
        'sections' => [
            'colors' => [
                'heading' => 'Brand colours',
                'description' => 'Each colour yields a scale of eleven shades (50 to 950) used for buttons, links and badges, on the public website and in the dashboards.',
            ],
            'preview' => [
                'heading' => 'Preview',
                'description' => 'The shades the theme will derive from each colour, and an exact WCAG measure of how readable the text written on it is. The preview updates with every change, before you save.',
            ],
        ],
        'fields' => [
            'primary_color' => [
                'label' => 'Primary colour',
                'helper' => 'Main buttons, links and active items. It is the 600 shade of its scale. The default is teal.',
            ],
            'secondary_color' => [
                'label' => 'Secondary colour',
                'helper' => 'Success messages and positive states. It is the 700 shade of its scale. The default is palm green.',
            ],
            'accent_color' => [
                'label' => 'Accent colour',
                'helper' => 'Warnings and highlights. It is the 500 shade of its scale and carries dark text. The default is ochre.',
            ],
        ],
        'validation' => [
            'hex' => 'Enter the colour in hexadecimal format, a # followed by six characters, for example #0E7C86.',
        ],
        'preview' => [
            'scale' => 'Shades of :color, from 50 to 950',
            'anchor' => 'chosen colour',
            'invalid' => 'Enter a valid colour to see the preview.',
            'sample' => 'Sample button',
            'text' => [
                'white' => 'white text',
                'dark' => 'dark text',
            ],
            'contrast' => 'Contrast of :text on shade :shade',
            'levels' => [
                'aaa' => 'Excellent (AAA)',
                'aa' => 'Passes (AA)',
                'aa_large' => 'Large text only',
                'fail' => 'Too low',
            ],
            'warnings' => [
                'white' => 'White text on “:color” is below the minimum contrast (4.5 to 1). Choose a darker colour so that it stays readable.',
                'dark' => 'Dark text on “:color” is below the minimum contrast (4.5 to 1). Choose a lighter colour so that it stays readable.',
            ],
        ],
        'actions' => [
            'reset' => [
                'label' => 'Restore default colours',
                'modal_heading' => 'Restore the default colours?',
                'modal_description' => 'The three colours go back straight away to the platform’s original identity: teal, palm green and ochre.',
                'submit' => 'Restore',
            ],
        ],
        'notifications' => [
            'reset' => 'The default colours have been restored.',
        ],
    ],

    'homepage' => [
        'fields' => [
            'hero_title' => 'Main title',
            'hero_subtitle' => 'Subtitle',
            'hero_primary_cta' => 'Main button label',
            'hero_secondary_cta' => 'Secondary button label',
            'show_values_block' => 'Values section (verse and hadith)',
            'show_live_counters' => 'Live counters',
        ],
    ],

    'registration' => [
        'sections' => [
            'access' => [
                'heading' => 'Open registration',
                'description' => 'Decide whether the platform accepts new sign-ups.',
            ],
            'institutions' => [
                'heading' => 'Registration rules of each institution',
                'description' => 'Each institution has its own rules: registrations open or closed, limited to its e-mail domains, and administrator approval of teacher and staff accounts. They are set on each institution’s page; the switch above closes registration on the whole platform, whatever those rules say.',
            ],
        ],
        'fields' => [
            'registration_open' => [
                'label' => 'Allow new accounts',
                'helper' => 'When off, the sign-up page is closed in every institution; existing members can still sign in.',
            ],
            /*
            | Former platform-wide rules, now set per institution: kept to label the older entries of the activity log.
            */
            'restrict_email_domains' => [
                'label' => 'Only accept certain domains',
            ],
            'allowed_email_domains' => [
                'label' => 'Allowed domains',
            ],
            'teachers_require_approval' => [
                'label' => 'Teacher accounts need approval',
            ],
            'staff_require_approval' => [
                'label' => 'Staff accounts need approval',
            ],
        ],
        'actions' => [
            'manage_institutions' => 'Set the institutions’ rules',
        ],
    ],

    'features' => [
        'areas' => [
            'community' => [
                'heading' => 'Community and communication',
                'description' => 'Spaces, discussions, messaging and announcements.',
            ],
            'activities' => [
                'heading' => 'Activities and projects',
                'description' => 'Events, field initiatives, student projects and the incubation path.',
            ],
            'outreach' => [
                'heading' => 'Programme and media',
                'description' => 'Agreements, partners and what the media and communication cell publishes.',
            ],
            'recognition' => [
                'heading' => 'Talents and recognition',
                'description' => 'Showcasing members’ talents and rewarding their involvement.',
            ],
        ],
        'modules' => [
            'community' => [
                'label' => 'My Community (MC)',
                'description' => 'Discussion spaces, teacher reflections, questions and polls.',
            ],
            'messaging' => [
                'label' => 'Messaging',
                'description' => 'One-to-one and group conversations in real time.',
            ],
            'announcements' => [
                'label' => 'Announcements and guidance',
                'description' => 'Targeted announcements with read acknowledgement, and the help centre.',
            ],
            'web_push' => [
                'label' => 'Browser notifications',
                'description' => 'Instant browser alerts, mainly for urgent announcements.',
            ],
            'events' => [
                'label' => 'Events',
                'description' => 'Workshops, campaigns and competitions, with registration, QR tickets and check-in.',
            ],
            'initiatives' => [
                'label' => 'Algerian Social Responsibility (ASR)',
                'description' => 'Field initiatives, applications, verified volunteer hours and impact metrics.',
            ],
            'projects' => [
                'label' => 'Future projects (SRFP)',
                'description' => 'Social responsibility project proposals, rubric-based reviews and voting.',
            ],
            'incubator' => [
                'label' => 'My Future Investment (MFI)',
                'description' => 'A personal incubation path from idea to launch, with a Lean Canvas and pitch days.',
            ],
            'agreements' => [
                'label' => 'Cooperation agreements',
                'description' => 'The register of agreements, each party’s commitments and signed copies, visible to the partners concerned.',
            ],
            'partners' => [
                'label' => 'Strategic partners',
                'description' => 'The partner directory and the logo strip on the homepage.',
            ],
            'news' => [
                'label' => 'Media and communication cell',
                'description' => 'News, photo albums and the press kit.',
            ],
            'newsletter' => [
                'label' => 'Newsletter',
                'description' => 'The sign-up form and the monthly newsletter.',
            ],
            'talents' => [
                'label' => 'Talents and potential',
                'description' => 'Talent profiles and portfolios, and the public talent directory.',
            ],
            'gamification' => [
                'label' => 'Points and badges',
                'description' => 'Points, badges, levels and leaderboards.',
            ],
        ],
    ],

];
