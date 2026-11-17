<?php

/*
 * Public site settings page and conversion funnel report (Phase 3 contract §7, §9.2).
 */
return [
    'settings' => [
        'navigation' => 'Public site settings',
        'title' => 'Public site settings',
        'subheading' => 'Search engine description, indexing, tracking-free measurement, the homepage test and the footer texts.',
        'sections' => [
            'seo' => [
                'heading' => 'Search engines',
                'description' => 'The description used when a page has none of its own, and whether search engines may index the site.',
            ],
            'analytics' => [
                'heading' => 'Measurement',
                'description' => 'First-party measurement with no third-party tool: anonymous counts, and a visitor identifier created only with the visitor’s consent.',
            ],
            'experiment' => [
                'heading' => 'Homepage test',
                'description' => 'Show one version of the headline and join button, or split visitors between the two versions to compare them.',
            ],
            'app' => [
                'heading' => 'Android app',
                'description' => 'The app’s Google Play link, once it is published there.',
            ],
            'footer' => [
                'heading' => 'Footer',
                'description' => 'The two introductory texts shown at the bottom of every public page.',
            ],
        ],
        'fields' => [
            'default_meta_description' => 'Default search engine description',
            'indexable' => 'Allow search engines to index the site',
            'analytics_enabled' => 'Enable first-party measurement',
            'hero_experiment_mode' => 'Display mode',
            'hero_active_variant' => 'Version shown',
            'play_store_url' => 'Google Play link',
            'footer_about' => 'Footer introduction',
            'footer_partnership' => 'Footer partnership text',
        ],
        'helpers' => [
            'indexable' => 'Only applies in production (or where the server configuration allows it); elsewhere pages stay non-indexable.',
            'analytics_enabled' => 'When off, no event is recorded and the consent banner is not shown.',
            'hero_experiment_mode' => 'In split mode each visitor sees one of the two versions at random; it is remembered only with their consent.',
            'hero_active_variant' => 'The version everyone sees in single-version mode.',
        ],
        'variants' => [
            'a' => 'Version A',
            'b' => 'Version B',
        ],
        'actions' => [
            'default_og_image' => 'Edit the default sharing image',
            'funnel' => 'Open the conversion report',
        ],
        'validation' => [
            'play_store_host' => 'The link must be a page on play.google.com.',
        ],
    ],

    'funnel' => [
        'navigation' => 'Conversion report',
        'title' => 'Conversion report',
        'subheading' => 'From a visit to the public site to sign-up and activation, in anonymous counts only.',
        'range' => [
            'heading' => 'Period',
            'description' => 'Both dates are included; the figures are refreshed every ten minutes.',
            'from' => 'From',
            'until' => 'To',
        ],
        'funnels' => [
            'join' => [
                'heading' => 'Joining',
                'description' => 'Public page views, “Join” clicks, accounts created, then activated members.',
            ],
            'app' => [
                'heading' => 'Android app',
                'description' => 'Views of the app page, APK downloads, then sign-ins from the app.',
            ],
            'partners' => [
                'heading' => 'Partnerships',
                'description' => '“Become a partner” clicks, then partner applications received.',
            ],
            'newsletter' => [
                'heading' => 'Newsletter',
                'description' => 'Subscribe clicks, subscriptions recorded, then confirmed.',
            ],
        ],
        'steps' => [
            'page_views' => 'Public page views',
            'cta_join' => '“Join” clicks',
            'sign_ups' => 'Accounts created',
            'activated' => 'Activated members',
            'app_page_views' => 'App page views',
            'apk_downloads' => 'APK downloads',
            'app_logins' => 'Sign-ins from the app',
            'cta_become_partner' => '“Become a partner” clicks',
            'partner_applications' => 'Partner applications',
            'cta_newsletter' => 'Newsletter subscribe clicks',
            'newsletter_subscribed' => 'Subscriptions recorded',
            'newsletter_confirmed' => 'Subscriptions confirmed',
        ],
        'rate_hint' => 'Rate relative to the previous step',
        'app_logins_pending' => 'This figure becomes available with the Android app.',
        'contact' => [
            'heading' => 'Contact messages',
            'description' => 'Messages sent through the contact form during the period.',
        ],
        'referrers' => [
            'heading' => 'Top referring sites',
        ],
        'utm_sources' => [
            'heading' => 'Top campaign sources',
        ],
        'empty' => 'No data for this period.',
        'ab' => [
            'heading' => 'Homepage version comparison',
            'description' => 'Accounts created per version are counted only for visitors who accepted measurement.',
            'variant' => 'Version',
            'impressions' => 'Impressions',
            'joins' => '“Join” clicks',
            'ctr' => 'Click-through rate',
            'sign_ups' => 'Accounts created',
        ],
        'privacy_note' => 'This report stores no IP address and no user identifier: events are anonymous, the visitor identifier exists only with the visitor’s consent, and events are erased once their retention period is over.',
    ],
];
