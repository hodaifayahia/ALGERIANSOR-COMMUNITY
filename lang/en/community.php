<?php

return [

    /*
    | Community module (Phase 4) — shared strings owned by the core. Feature strings live in spaces.php, posts.php,
    | comments.php, moderation.php and community-admin.php.
    */

    'nav' => [
        'feed' => 'My community',
        'spaces' => 'Spaces and clubs',
        'space' => 'Space',
        'post' => 'Post',
    ],

    'access_help' => [
        'open' => 'Any member of your institution can join straight away and read the posts.',
        'request' => 'Join requests go to the space owner or its coordinators for approval.',
        'invite' => 'Only members and people invited to join can see this space.',
    ],

    'common' => [
        'members_count' => 'Members: :count',
        'reading_minutes' => 'Reading time (minutes): :minutes',
        'empty_heading' => 'Nothing here yet',
        'empty_description' => 'Content will appear here as soon as it is available.',
        'edited' => 'Edited',
        'deleted_member' => 'Deleted member',
    ],

    'errors' => [
        'banned_words' => 'The text contains expressions that are not accepted in the community. Please edit it and try again.',
        'too_long' => 'The text is too long. Maximum number of characters: :max.',
        'rate_limited' => 'You have done this too many times in a short while. Please try again in a moment.',
        'muted' => 'Your participation in this space is paused for now, so you cannot post or comment.',
        'banned' => 'You can no longer take part in this space.',
        'comments_closed' => 'Comments are closed on this post.',
        'poll_closed' => 'Voting on this poll has ended.',
        'not_member' => 'Join the space first to take part.',
        'already_reported' => 'You have already reported this content; your report is being reviewed.',
        'not_allowed' => 'You cannot do this.',
    ],

    'notifications' => [
        'mentioned' => [
            'title' => ':name mentioned you',
            'body_post' => 'In the post “:title” in the :space space.',
            'body_comment' => 'In a comment on the post “:title” in the :space space.',
            'action' => 'View',
        ],
    ],

];
