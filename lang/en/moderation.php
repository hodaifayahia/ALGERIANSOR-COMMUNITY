<?php

return [

    /*
    | Community — moderation (Phase 4): reports, inline moderation, the reports queue and the community settings.
    | Owner: p4-moderation.
    */

    'heading' => 'Moderation',

    'menu' => [
        'label' => 'More options',
    ],

    'actions' => [
        'report' => [
            'label' => 'Report',
            'heading_post' => 'Report a post',
            'heading_comment' => 'Report a comment',
            'description' => 'Your report goes to the moderators; your name is not shown to the author. Choose the closest reason.',
            'submit' => 'Send report',
            'details' => 'Details (optional)',
            'details_help' => 'Anything that helps the moderators understand the problem, in 500 characters at most.',
        ],
        'hide' => [
            'label' => 'Hide',
            'heading' => 'Hide this content',
            'description' => 'Only its author and the space’s moderators will see it from now on; its open reports count as handled.',
            'submit' => 'Hide',
        ],
        'unhide' => [
            'label' => 'Unhide',
            'heading' => 'Make this content visible',
            'description' => 'The content becomes visible to every member of the space again. If it was hidden automatically, its open reports are dismissed.',
            'submit' => 'Unhide',
        ],
        'remove' => [
            'label' => 'Remove',
            'heading' => 'Remove this content',
            'description' => 'The content is removed from the space and its open reports count as handled. The platform administration can restore it if needed.',
            'submit' => 'Remove',
        ],
    ],

    'notifications' => [
        'reported' => 'Thank you, your report has been sent to the moderators.',
        'hidden' => 'The content has been hidden.',
        'unhidden' => 'The content is visible again.',
        'removed' => 'The content has been removed.',
        'auto_hidden' => [
            'title_post' => 'A post was hidden automatically after several reports',
            'title_comment' => 'A comment was hidden automatically after several reports',
            'body_post' => 'The post “:title” in :space is waiting for your review.',
            'body_comment' => 'A comment on the post “:title” in :space is waiting for your review.',
            'action' => 'Review',
        ],
    ],

    'notice' => [
        'post' => [
            'automatic' => 'This post was hidden automatically after several reports; other members cannot see it until you review it.',
            'manual' => 'A moderator hid this post: only its author and the space’s moderators can see it.',
            'author' => 'Your post is hidden from other members until the space’s moderators review it.',
        ],
        'comment' => [
            'automatic' => 'This comment was hidden automatically after several reports; other members cannot see it until you review it.',
            'manual' => 'A moderator hid this comment: only its author and the space’s moderators can see it.',
            'author' => 'Your comment is hidden from other members until the space’s moderators review it.',
        ],
    ],

    'admin' => [
        'navigation' => 'Reports',
        'navigation_badge' => 'Open reports',
        'record_title' => 'Content report',
        'subheading' => 'Members’ reports about posts and comments. Each action covers every open report of the same content.',
        'fields' => [
            'target_type' => 'Content type',
            'excerpt' => 'Content',
            'open_reports' => 'Open reports on the content',
            'status' => 'Report status',
            'reported_at' => 'Reported',
            'target_missing' => 'The content no longer exists',
            'target_state' => 'Content state',
            'author' => 'Author of the content',
            'published_at' => 'Published',
            'none' => 'Not set',
            'conversation' => 'Conversation',
        ],
        'sections' => [
            'target' => 'Reported content',
            'context' => 'Context',
            'reports' => 'Every report about this content',
        ],
        'states' => [
            'visible' => 'Visible',
            'hidden' => 'Hidden by a moderator',
            'auto_hidden' => 'Hidden automatically',
            'removed' => 'Removed',
            'missing' => 'Not found',
        ],
        'actions' => [
            'more' => 'Resolve',
            'note_help' => 'Internal note saved with the reports, never shown to members. 500 characters at most.',
            'dismiss' => [
                'label' => 'Dismiss reports',
                'heading' => 'Dismiss the reports',
                'description' => 'The content is acceptable: all its open reports are closed, and it becomes visible again if it was hidden automatically.',
                'submit' => 'Dismiss',
            ],
            'hide' => [
                'label' => 'Hide content',
                'heading' => 'Hide the content',
                'description' => 'The content stays hidden from members (except its author and the space’s moderators) and all its open reports count as handled.',
                'submit' => 'Hide',
            ],
            'remove' => [
                'label' => 'Remove content',
                'heading' => 'Remove the content',
                'description' => 'The content is removed from the space and all its open reports count as handled.',
                'submit' => 'Remove',
            ],
            'ban_author' => [
                'label' => 'Ban the author from the space',
                'heading' => 'Ban the author from the space',
                'description' => 'The author can no longer take part in this space; the content is hidden and its open reports count as handled.',
                'submit' => 'Ban and hide',
            ],
            'dismiss_message' => [
                'label' => 'Dismiss reports',
                'heading' => 'Dismiss the message’s reports',
                'description' => 'The message is acceptable: all its open reports are closed without action.',
                'submit' => 'Dismiss',
            ],
            'remove_message' => [
                'label' => 'Remove message',
                'heading' => 'Remove the message for everyone',
                'description' => 'The text and attachments are removed, participants see “This message was deleted” and its open reports count as handled.',
                'submit' => 'Remove',
            ],
        ],
        'notifications' => [
            'dismissed' => 'The reports were dismissed.',
            'hidden' => 'The content was hidden and the reports handled.',
            'removed' => 'The content was removed and the reports handled.',
            'banned' => 'The author was banned from the space and the content hidden.',
        ],
        'empty_state' => [
            'heading' => 'No reports',
            'description' => 'Members’ reports about posts and comments will appear here.',
        ],
    ],

    'settings' => [
        'sections' => [
            'words' => [
                'heading' => 'Banned expressions',
                'description' => 'A post or comment containing one of these expressions as a whole word is refused, without the expression being named to the member. There is no need to add variants with accents, case, Arabic vowel marks, the article “ال” or attached particles: the filter recognises them. Avoid words with a common neutral meaning.',
            ],
            'reports' => [
                'heading' => 'Reports',
                'description' => 'When the open reports on a post or a comment reach this threshold, it is hidden automatically and the space’s moderators are alerted to review it.',
            ],
        ],
        'fields' => [
            'banned_words_ar' => [
                'label' => 'Banned expressions in Arabic',
                'helper' => 'Press Enter or a comma after each expression. At most 200 expressions of 60 characters each.',
            ],
            'banned_words_fr' => [
                'label' => 'Banned expressions in French',
                'helper' => 'Press Enter or a comma after each expression. At most 200 expressions of 60 characters each.',
            ],
            'auto_hide_threshold' => [
                'label' => 'Reports before automatic hiding',
                'helper' => 'Between 2 and 20.',
            ],
            'placeholder' => 'Add an expression',
        ],
    ],

];
