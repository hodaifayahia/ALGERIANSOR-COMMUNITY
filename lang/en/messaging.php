<?php

return [
    /*
    | Messaging (Phases 5-6): the messages page, its actions and the refusals of the messaging services.
    */
    'deleted_message' => 'This message was deleted',
    'unknown_member' => 'Unknown member',
    'badge_tooltip' => 'Conversations with unread messages',

    'indicator' => [
        'label' => 'Messages',
        'unread' => '{0} No new messages|{1} 1 conversation with unread messages|[2,*] :count conversations with unread messages',
    ],

    'list' => [
        'heading' => 'Conversations',
        'search' => 'Search conversations',
        'unread' => 'Unread messages:',
        'no_messages' => 'No messages yet',
        'empty_heading' => 'No conversations yet',
        'empty_description' => 'Start a conversation with a teacher or a fellow student you share a space, an event or an initiative with.',
    ],

    'thread' => [
        'heading' => 'Conversation',
        'none_heading' => 'Choose a conversation',
        'none_description' => 'Choose a conversation from the list or start a new one.',
        'back' => 'Back to conversations',
        'participants' => 'Participants: :count',
        'show_participants' => 'Participants',
        'group_admin' => 'Group admin',
        'menu' => 'Conversation options',
        'message_menu' => 'Message options',
        'load_older' => 'Show older messages',
        'edited' => 'edited',
        'empty' => 'No messages in this conversation yet.',
        'attachment_only' => 'Attachment',
        'cannot_send' => 'You cannot write in this conversation: one member blocked the other or left it.',
    ],

    'composer' => [
        'placeholder' => 'Write your message…',
        'send' => 'Send',
        'files_help' => 'Images or PDF files, at most :count files and :kb KB per file.',
    ],

    'fields' => [
        'type' => 'Conversation type',
        'members' => 'Members',
        'title' => 'Group name',
        'body' => 'Message text',
        'report_details' => 'More details (optional)',
    ],

    'actions' => [
        'new' => [
            'label' => 'New conversation',
            'heading' => 'Start a conversation',
            'submit' => 'Start',
        ],
        'rename' => ['label' => 'Rename group'],
        'add' => ['label' => 'Add participants', 'submit' => 'Add'],
        'remove' => ['label' => 'Remove from group', 'heading' => 'Remove this member from the group?'],
        'leave' => [
            'label' => 'Leave group',
            'heading' => 'Leave the group?',
            'description' => 'You will no longer receive this group’s messages and will only come back if an admin adds you.',
        ],
        'clear' => [
            'label' => 'Clear conversation',
            'heading' => 'Clear the conversation for you?',
            'description' => 'The current messages are hidden for you only; the other participants still see them.',
        ],
        'block' => [
            'label' => 'Block this member',
            'heading' => 'Block this member?',
            'description' => 'Neither of you can write to the other or start a conversation while the block is active.',
        ],
        'unblock' => ['label' => 'Unblock', 'heading' => 'Unblock this member?'],
        'edit' => ['label' => 'Edit', 'heading' => 'Edit message'],
        'delete_for_me' => ['label' => 'Delete for me', 'heading' => 'Delete the message for you only?'],
        'delete_for_everyone' => [
            'label' => 'Delete for everyone',
            'heading' => 'Delete the message for everyone?',
            'description' => 'The text and attachments are removed; participants see “This message was deleted”.',
        ],
        'report' => [
            'label' => 'Report message',
            'heading' => 'Report a message',
            'description' => 'Moderators only see this message, never the whole conversation.',
            'submit' => 'Send report',
        ],
    ],

    'notifications' => [
        'renamed' => 'The group was renamed.',
        'added' => 'Participants added: :count',
        'removed' => 'The member was removed from the group.',
        'left' => 'You left the group.',
        'cleared' => 'The conversation was cleared for you.',
        'blocked' => 'The member was blocked.',
        'unblocked' => 'The block was lifted.',
        'edited' => 'The message was edited.',
        'deleted' => 'The message was deleted.',
        'reported' => 'Thank you, your report was sent to the moderators.',
    ],

    'errors' => [
        'not_found' => 'This conversation or message is not available.',
        'not_allowed' => 'You are not allowed to do this.',
        'cannot_start' => 'You cannot start a conversation with this member.',
        'cannot_add' => 'You cannot add :name to the group.',
        'cannot_remove_self' => 'You cannot remove yourself; leave the group instead.',
        'cannot_block' => 'This member cannot be blocked.',
        'members_required' => 'Choose at least one member.',
        'group_full' => 'Maximum number of participants: :count',
        'title_required' => 'The group name is required.',
        'empty' => 'Write a message or attach a file.',
        'too_long' => 'Maximum message length: :count characters',
        'too_many_files' => 'Maximum number of attachments: :count',
        'invalid_file' => 'File type not accepted: images and PDF files only.',
        'invalid_file_size' => 'Accepted attachments: images or PDF files, at most :kb KB per file.',
        'already_reported' => 'You already reported this message.',
        'rate_limited' => 'Too many attempts, try again in :seconds seconds.',
    ],
];
