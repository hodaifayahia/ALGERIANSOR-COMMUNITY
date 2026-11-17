<?php

/*
 * Admin form labels and help texts of the narrative section types (Phase 3 contract §11.1, owner: T2):
 * hero, who we are, partnership, feature tour, audiences, how it works, live impact, featured now, app showcase,
 * final call to action, values block, pillars, page header, use cases, benefits and free text.
 */

return [

    'common' => [
        'eyebrow' => 'Eyebrow (short line above the heading)',
        'key' => 'Identifier',
        'key_help' => 'Lower-case Latin letters, digits and underscores, unique in the list, for example: sign_up.',
        'title' => 'Title',
        'text' => 'Text',
        'label' => 'Label',
        'cta' => 'Button label',
        'cta_href' => 'Button link',
        'more_href' => '“Learn more” link',
        'primary_cta' => 'Main button label',
        'primary_href' => 'Main button link',
        'secondary_cta' => 'Second button label',
        'secondary_href' => 'Second button link',
        'feature_flag' => 'Related module',
        'feature_flag_help' => 'While this module is not available, the item shows “Coming soon” and has no link.',
        'limit' => 'Number of items shown',
        'company_profile_help' => 'The company texts of this section are edited on the company profile page.',
    ],

    'modules' => [
        'community' => 'Community',
        'events' => 'Events',
        'initiatives' => 'Initiatives',
        'projects' => 'Future projects',
        'incubator' => 'Incubator',
        'talents' => 'Talents',
        'academy' => 'ASR Academy',
        'messaging' => 'Messages',
        'gamification' => 'Badges and certificates',
        'partners' => 'Partners',
        'news' => 'News',
        'agreements' => 'Agreements',
        'announcements' => 'Announcements',
    ],

    'screens' => [
        'feed' => 'Feed',
        'qr_ticket' => 'QR code ticket',
        'hours_logging' => 'Logging hours',
        'chat' => 'Chat',
        'badges' => 'Badges',
    ],

    'hero' => [
        'variants' => 'Headline variants',
        'variant_a' => 'Variant A (default)',
        'variant_b' => 'Variant B (headline test)',
        'variants_help' => 'Variant B is shown only when the headline test is switched on in the public site settings.',
        'headline' => 'Headline',
        'explanation' => 'Explanation',
        'primary_cta' => 'Join button label',
        'promise' => 'Promise',
        'primary_cta_signed_in' => 'Button label for signed-in members',
        'secondary_cta' => 'App button label',
        'secondary_cta_prerelease' => 'App button label before the release',
        'video_label' => 'Description of the background video',
        'images_alt' => 'Description of the field photos',
        'show_counters' => 'Show the live counters',
        'counter_metrics' => 'Counters shown (four at most)',
        'mockup_screens' => 'App screens shown in the phones (three at most)',
        'media' => 'Images and video',
        'media_help' => 'Without a cover image, the default artwork is shown. The video plays muted, only on fast connections and when the visitor allows motion.',
    ],

    'who_we_are' => [
        'mission_label' => 'Mission label',
        'vision_label' => 'Vision label',
        'values_heading' => 'Values heading',
        'story_heading' => 'Story heading',
        'about_link' => 'Label of the link to the about page',
    ],

    'partnership' => [
        'diagram_label' => 'Description of the partnership diagram',
        'parties' => 'Parties',
        'party' => [
            'faculty' => 'The faculty (the university)',
            'algeriansor' => 'ALGERIANSOR COMMUNITY',
            'students' => 'The students',
        ],
        'party_help' => 'The faculty name comes from the lead faculty chosen on the company profile page when it is set.',
        'name' => 'Name',
        'role' => 'Role',
        'detail' => 'Details',
        'agreement_label' => 'Agreement status label',
        'agreement_link' => 'Label of the link to the agreement',
        'show_agreement_badge' => 'Show the agreement status',
    ],

    'feature_tour' => [
        'tablist_label' => 'Description of the tab list',
        'tabs' => 'Tabs',
        'href' => 'Link of the tab',
        'bullets' => 'Bullet points',
        'tab_keys' => 'Tabs shown on this page',
        'tab_keys_help' => 'Leave empty to show every tab in the order of the list.',
    ],

    'audiences' => [
        'cards' => 'Cards',
        'value' => 'Value for this audience',
    ],

    'how_it_works' => [
        'steps' => 'Steps',
        'video_heading' => 'Video heading',
        'show_video' => 'Show the explainer video',
        'show_video_help' => 'The video link is set on the company profile page; nothing loads from YouTube until the visitor clicks.',
    ],

    'live_impact' => [
        'metrics_help' => 'A figure without data, or below the publication threshold, is not shown.',
        'charts' => 'Charts shown',
        'show_report_link' => 'Show the link to the impact page',
    ],

    'featured_now' => [
        'show_events' => 'Show upcoming events',
        'show_opportunities' => 'Show open opportunities',
        'show_story' => 'Show the latest impact story',
    ],

    'app_showcase' => [
        'screens' => 'Screens',
        'screen' => 'Screen',
        'advantages_heading' => 'Advantages heading',
        'advantages' => 'Advantages',
        'prerelease' => 'Before the release',
        'prerelease_badge' => 'Badge',
        'prerelease_heading' => 'Heading',
        'prerelease_text' => 'Text',
        'prerelease_cta' => 'Button label (newsletter sign-up)',
    ],

    'final_cta' => [
        'text' => 'Text',
        'join' => 'Main button label',
        'primary_href' => 'Main button link',
        'secondary_label' => 'Second button label',
        'secondary_href' => 'Second button link',
        'secondary_help' => 'Without a second button, the app and contact buttons are shown.',
        'download' => 'App button label',
        'download_prerelease' => 'App button label before the release',
        'contact' => 'Contact button label',
    ],

    'values_block' => [
        'help' => 'This block shows the verse and the hadith of the approved values file; only its heading is edited here.',
    ],

    'pillars' => [
        'items' => 'Pillars',
        'code' => 'Short code',
        'name' => 'Name',
        'value' => 'Description',
        'href' => 'Link',
    ],

    'page_hero' => [
        'image' => 'Illustration',
        'note' => 'Note under the buttons',
    ],

    'use_cases' => [
        'items' => 'Examples',
        'cause' => 'Related cause',
        'image' => 'Illustration',
    ],

    'benefits' => [
        'items' => 'Benefits',
    ],

    'rich_text' => [
        'body' => 'Text',
        'body_help' => 'Limited Markdown: paragraphs, **bold**, *italics*, lists and links. HTML is removed.',
    ],

];
