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
        'features' => 'Modules',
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
        'homepage' => [
            'navigation' => 'Homepage',
            'title' => 'Homepage',
            'subheading' => 'The hero texts and the optional sections of the website’s homepage.',
        ],
        'registration' => [
            'navigation' => 'Registration',
            'title' => 'Registration settings',
            'subheading' => 'Who can create an account, with which e-mail address, and when an administrator must approve it.',
        ],
        'features' => [
            'navigation' => 'Modules',
            'title' => 'Platform modules',
            'subheading' => 'Turn the platform’s modules on or off. A module that is off disappears from menus and pages for everyone; its data is kept.',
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
        'sections' => [
            'hero' => [
                'heading' => 'Hero',
                'description' => 'What visitors see first: a title that explains the platform in one sentence, a subtitle and the labels of the two call-to-action buttons. The Arabic text is required; it is shown in place of any translation left empty.',
            ],
            'blocks' => [
                'heading' => 'Optional sections',
                'description' => 'Show or hide the optional sections of the homepage.',
            ],
        ],
        'fields' => [
            'hero_title' => 'Main title',
            'hero_subtitle' => 'Subtitle',
            'hero_primary_cta' => 'Main button label',
            'hero_secondary_cta' => 'Secondary button label',
            'show_values_block' => 'Values section (verse and hadith)',
            'show_live_counters' => 'Live counters',
        ],
        'helpers' => [
            'show_values_block' => 'Shows near the end of the page, in Arabic calligraphy, the verse of Surah Al-Ma’idah on cooperating in righteousness and piety, and the hadith likening believers to a building.',
            'show_live_counters' => 'Shows in the hero the number of members, verified volunteer hours and initiatives, updated automatically.',
        ],
    ],

    'registration' => [
        'sections' => [
            'access' => [
                'heading' => 'Open registration',
                'description' => 'Decide whether the platform accepts new sign-ups.',
            ],
            'domains' => [
                'heading' => 'E-mail domains',
                'description' => 'Limit sign-ups to university addresses, for example.',
            ],
            'approval' => [
                'heading' => 'Administrator approval',
                'description' => 'A student account becomes active once its e-mail address is confirmed. Accounts that need approval stay pending, and administrators are notified.',
            ],
        ],
        'fields' => [
            'registration_open' => [
                'label' => 'Allow new accounts',
                'helper' => 'When off, the sign-up page is closed; existing members can still sign in.',
            ],
            'restrict_email_domains' => [
                'label' => 'Only accept certain domains',
                'helper' => 'When on, only addresses ending with one of the allowed domains below are accepted.',
            ],
            'allowed_email_domains' => [
                'label' => 'Allowed domains',
                'helper' => 'Type a domain and press Enter, for example univ-ghardaia.dz. The domain must match what follows the @ exactly, so add a subdomain on its own. Domains are saved in lowercase and only apply when the option above is on.',
                'placeholder' => 'Add a domain',
            ],
            'teachers_require_approval' => [
                'label' => 'Teacher accounts need approval',
                'helper' => 'A new teacher account stays pending until an administrator approves it.',
            ],
            'staff_require_approval' => [
                'label' => 'Staff accounts need approval',
                'helper' => 'A new staff account stays pending until an administrator approves it.',
            ],
        ],
        'validation' => [
            'domain' => '“:domain” is not a valid domain name. Enter the domain alone, for example univ-ghardaia.dz.',
            'domains_required' => 'Add at least one domain, or stop limiting sign-ups to certain domains.',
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
                'description' => 'The register of agreements, each party’s commitments and renewal reminders.',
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
