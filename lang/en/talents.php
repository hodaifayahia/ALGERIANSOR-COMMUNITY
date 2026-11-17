<?php

/*
| Talent profiles (Phase 8 contract §8.1, ADR P8-B): the student's profile form, the directory, the profile view and the
| public page. Owner: p8-talents.
*/

return [

    'placeholder' => [
        'heading' => 'Skills profiles are being prepared',
        'description' => 'This page will be available soon.',
    ],

    'form' => [
        'subheading' => 'Present your skills and interests, and choose who can see your profile.',
        'sections' => [
            'about' => 'About you',
            'portfolio' => 'Portfolio',
            'visibility' => 'Visibility and opportunities',
        ],
        'headline' => 'Professional headline',
        'headline_help' => 'A short sentence summing up what you do best, for example “Graphic designer and front-end developer”.',
        'bio' => 'About',
        'categories' => 'Fields',
        'skills' => 'Skills',
        'skills_help' => 'Press Enter after each skill. Maximum: :count skills.',
        'links' => 'Links to your work',
        'links_help' => 'Links starting with https:// only. Maximum: :count links.',
        'add_link' => 'Add a link',
        'link_label' => 'Link name',
        'link_url' => 'Link',
        'https_only' => 'The link must start with https://',
        'files' => 'Portfolio files',
        'files_help' => 'PDF or images (JPG, PNG, WebP). Maximum: :count files, :size MB each. Files stay private and never appear on the public page.',
        'open' => 'Open to opportunities',
        'open_help' => 'Tells people viewing your profile that you are available for an internship, volunteering or a job.',
        'visibility' => 'Who can see my profile?',
        'public_consent' => 'I agree that my skills profile (name, headline, about, fields and skills) is published on the public talents page on the Internet.',
        'public_consent_help' => 'You can withdraw your consent at any time by choosing another visibility: your profile then leaves the public page immediately.',
        'preview' => 'Preview my profile',
        'save' => 'Save profile',
        'saved' => 'Your skills profile has been saved.',
    ],

    'visibility_help' => [
        'private' => 'Only you.',
        'institution' => 'Members of your institution and the platform administration.',
        'partners' => 'Members of your institution and the approved partners of the platform.',
        'public' => 'All of the above, plus the public talents page on the Internet.',
    ],

    'directory' => [
        'search' => 'Search by name, headline or skill',
        'category' => 'Field',
        'all_categories' => 'All fields',
        'open_only' => 'Open to opportunities only',
        'open' => 'Open to opportunities',
        'hidden' => 'Hidden',
        'hide' => 'Hide',
        'show' => 'Show',
        'hide_confirm' => 'Hide this profile from the directory and the public page?',
        'show_confirm' => 'Show this profile again?',
        'hidden_done' => 'The profile has been hidden.',
        'shown_done' => 'The profile is visible again.',
        'empty' => 'No matching profiles',
        'empty_help' => 'Try other keywords or remove the filters.',
    ],

    'view' => [
        'skills' => 'Skills',
        'portfolio' => 'Portfolio',
    ],

    'public' => [
        'title' => 'Our students’ talents',
        'intro' => 'Students who chose to share their skills profile publicly.',
        'empty' => 'No public profiles for now.',
    ],

    'errors' => [
        'already_exists' => 'You already have a skills profile.',
        'consent_required' => 'You must agree to the public publication of your profile before choosing this level.',
        'not_allowed' => 'You cannot perform this action.',
    ],

];
