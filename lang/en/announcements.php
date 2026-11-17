<?php

return [
    'empty' => 'No announcements at the moment.',
    'empty_description' => 'Announcements addressed to you by the university, your institution and your spaces will appear here.',
    'list_heading' => 'Current announcements',
    'select_prompt' => 'Choose an announcement from the list to read it.',
    'unread' => 'New',
    'needs_ack' => 'Awaiting your acknowledgement',
    'ack_help' => 'The author asks you to confirm that you have read this announcement.',
    'acknowledged_on' => 'You acknowledged it on :date',
    'published_on' => 'Published on :date',
    'expires_on' => 'Expires on :date',
    'national' => 'National announcement',
    'attachments' => 'Attachments',
    'badge_tooltip' => 'Announcements awaiting your acknowledgement',
    'list_separator' => ', ',

    'actions' => [
        'acknowledge' => 'I have read it',
        'back' => 'Back to the list',
        'view_all' => 'All announcements',
    ],

    'flash' => [
        'acknowledged' => 'Thank you, your acknowledgement has been recorded.',
        'not_available' => 'This announcement is no longer available.',
    ],

    'widget' => [
        'heading' => 'Latest announcements',
    ],

    'status' => [
        'scheduled' => 'Scheduled',
        'active' => 'Active',
        'expired' => 'Expired',
    ],

    'admin' => [
        'empty' => 'No announcements yet.',
        'national' => 'National (all institutions)',
        'sections' => [
            'content' => 'Announcement content',
            'audience' => 'Audience',
            'schedule' => 'Publication and expiry',
            'attachments' => 'Attachments',
        ],
        'fields' => [
            'national' => 'All institutions (national announcement)',
            'institution_help' => 'Leave empty for a national announcement reaching every institution. The institution cannot be changed after creation.',
            'priority_help' => 'Urgent announcements are e-mailed to everyone, whatever their preferences.',
            'requires_acknowledgement_help' => 'Each member of the audience is asked to click "I have read it"; follow the answers in the read report.',
            'audience_locked' => 'The announcement has been sent: its audience can no longer be changed.',
            'teacher_audience_help' => 'Your announcements are addressed to the members of one of the spaces you moderate.',
            'publish_at_help' => 'Leave empty to publish now; the announcement is sent to its audience within minutes.',
            'expires_at_help' => 'After this date the announcement disappears from members\' pages. Leave empty to keep it visible.',
            'attachments_help' => 'Up to :count files (PDF, Word, PowerPoint, Excel or images), :size MB each.',
            'target' => 'Selection',
            'author' => 'Author',
            'not_sent' => 'Not sent yet',
        ],
        'columns' => [
            'status' => 'Status',
            'immediately' => 'Immediately',
            'acknowledged' => 'Acknowledgements',
            'acknowledged_of' => ':count of :total',
        ],
        'report' => [
            'heading' => 'Read report',
            'summary' => 'Audience: :audience · Read: :read · Acknowledged: :acknowledged',
            'read' => 'Read',
            'not_read' => 'Not read yet',
            'not_acknowledged' => 'Not acknowledged yet',
            'filter_not_acknowledged' => 'Not acknowledged',
            'empty' => 'The audience has no members.',
        ],
    ],

    'validation' => [
        'invalid_target' => 'This choice is not valid for this announcement.',
        'space_not_moderated' => 'Choose a space you moderate.',
        'expires_after' => 'The expiry date must be after the publication date.',
    ],

    'notifications' => [
        'published' => [
            'title' => 'New announcement: :title',
            'title_urgent' => 'Urgent announcement: :title',
            'action' => 'Read the announcement',
        ],
    ],
];
