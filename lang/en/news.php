<?php

/*
| News (Phase 8, ADR P8-F): the admin resource of news articles and the public news pages.
*/

return [

    'placeholder' => [
        'heading' => 'News is being prepared',
        'description' => 'This page will be available soon.',
    ],

    'public' => [
        'title' => 'News',
        'intro' => 'The latest news of Algerian Social Responsibility and its activities.',
        'empty' => 'No news has been published yet.',
    ],

    'status' => [
        'label' => 'Status',
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'published' => 'Published',
    ],

    'form' => [
        'sections' => [
            'content' => 'Article content',
            'publication' => 'Publication',
            'cover' => 'Cover image',
        ],
        'content_help' => 'Arabic is required; without a French or English translation, the Arabic text is shown.',
        'slug_help' => 'Lowercase Latin letters, digits and hyphens only. Leave empty to generate it from the French or English title.',
        'published_at_help' => 'Leave empty to keep a draft, or pick a future date to schedule publication.',
        'cover_help' => 'JPEG, PNG or WebP image, cropped to 1200×630, :size MB at most.',
    ],

    'actions' => [
        'publish' => 'Publish now',
        'unpublish' => 'Unpublish',
        'view_on_site' => 'View on site',
        'published' => 'The article is published.',
        'unpublished' => 'The article is back to draft.',
    ],

    'errors' => [
        'slug_taken' => 'This identifier is already used by another article.',
        'slug_invalid' => 'The identifier accepts lowercase Latin letters, digits and hyphens only.',
        'title_required' => 'The Arabic title is required.',
        'body_required' => 'The Arabic text is required.',
        'not_allowed' => 'You cannot perform this action.',
    ],

];
