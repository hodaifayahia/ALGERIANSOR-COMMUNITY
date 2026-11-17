<?php

return [

    /*
    | Community — administration (Phase 4): spaces and clubs resource, its members and posts. Owner: p4-admin.
    */

    'heading' => 'Community administration',

    'sections' => [
        'details' => 'Space',
        'texts' => 'Description and rules',
        'cover' => 'Cover image',
    ],

    'fields' => [
        'institution_help' => 'The space belongs to this institution for good: only its members can take part.',
        'kind_help' => 'A club works like a space and its members can also hold the president, secretary and treasurer offices.',
        'owner_help' => 'An active teacher or student of the institution. Changing the owner keeps the former owner as a coordinator.',
        'cover_help' => 'JPEG, PNG or WebP image. Maximum size in MB: :size.',
    ],

    'table' => [
        'no_owner' => 'No owner',
        'posts' => 'Posts',
        'more_actions' => 'More actions',
    ],

    'empty_state' => [
        'heading' => 'No spaces yet',
        'description' => 'Create the first space or club so members can exchange ideas.',
    ],

    'validation' => [
        'not_participant' => 'Choose an active teacher or student of the space’s institution.',
    ],

    'members' => [
        'title' => 'Members',
        'empty_heading' => 'No members yet',
        'empty_description' => 'Add members, or wait for them to join the space.',
        'fields' => [
            'user' => 'Member',
            'user_help' => 'Search by name or e-mail among the active teachers and students of the institution.',
            'office_help' => 'An office has a single holder: assigning it removes it from the previous holder.',
            'no_office' => 'No office',
            'duration' => 'Duration',
        ],
        'actions' => [
            'add' => 'Add a member',
            'change_role' => 'Change role',
            'assign_office' => 'Club office',
            'mute' => 'Mute',
            'mute_description' => 'The member keeps reading the space but cannot post or comment until the end of the period.',
            'unmute' => 'Unmute',
            'ban' => 'Ban from the space',
            'ban_description' => 'The member loses access to the space and can no longer see it.',
            'unban' => 'Lift the ban',
            'unban_description' => 'The member can see the space again and ask to join it.',
            'remove' => 'Remove from the space',
            'remove_description' => 'The member leaves the space; they can join again later according to its access.',
        ],
        'notifications' => [
            'added' => 'Member added',
            'role_changed' => 'Role changed',
            'office_assigned' => 'Club office updated',
            'muted' => 'Member muted',
            'unmuted' => 'Member unmuted',
            'banned' => 'Member banned from the space',
            'unbanned' => 'Ban lifted',
            'removed' => 'Member removed',
        ],
    ],

    'posts' => [
        'title' => 'Posts',
        'untitled' => 'Untitled post',
        'no_body' => 'This post has no text.',
        'empty_heading' => 'No posts yet',
        'empty_description' => 'Posts published in this space will appear here.',
        'fields' => [
            'author' => 'Author',
            'hidden' => 'Hidden',
            'removed_at' => 'Removed on',
            'note' => 'Note (optional)',
            'note_help' => 'Kept in the audit log with the decision; the author does not see it.',
        ],
        'actions' => [
            'view' => 'View the post',
            'close' => 'Close',
            'hide' => 'Hide',
            'hide_description' => 'Only the author and the space moderators will still see the post. Its open reports are marked as handled.',
            'unhide' => 'Show again',
            'unhide_description' => 'The post becomes visible to the members of the space again.',
            'remove' => 'Remove',
            'remove_description' => 'The post disappears from the community; it can be restored from this list.',
            'restore' => 'Restore',
        ],
        'notifications' => [
            'hidden' => 'Post hidden',
            'unhidden' => 'Post visible again',
            'removed' => 'Post removed',
            'restored' => 'Post restored',
        ],
    ],

];
