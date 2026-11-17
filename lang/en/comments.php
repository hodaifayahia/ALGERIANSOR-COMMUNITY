<?php

return [

    /*
    | Community — comments, replies and best answers (Phase 4). Owner: p4-comments.
    */

    'heading' => 'Comments',
    'count' => 'Comments: :count',
    'replies_label' => 'Replies',
    'reactions_label' => 'Reactions',
    'best_answer' => 'Best answer',
    'hidden_badge' => 'Hidden',
    'load_more' => 'Show earlier comments',
    'earlier' => 'Earlier comments not shown: :count',
    'hidden_notice' => 'This comment is hidden from other members until the space coordinators review it.',

    'composer' => [
        'label' => 'Add a comment',
    ],

    'fields' => [
        'body' => 'Comment text',
        'body_placeholder' => 'Write your comment… Type @ to mention a member',
    ],

    'actions' => [
        'send' => 'Post comment',
        'reply' => 'Reply',
        'reply_heading' => 'Reply to the comment',
        'edit' => 'Edit',
        'edit_heading' => 'Edit the comment',
        'save' => 'Save changes',
        'delete' => 'Delete',
        'delete_heading' => 'Delete the comment',
        'delete_description' => 'The comment and its replies will be deleted. This cannot be undone.',
        'mark_best' => 'Mark as best answer',
        'clear_best' => 'Remove best answer',
        'clear_best_heading' => 'Remove the best answer',
        'more' => 'Comment options',
    ],

    'notifications_ui' => [
        'created' => 'Your comment has been posted.',
        'replied' => 'Your reply has been posted.',
        'updated' => 'Changes saved.',
        'deleted' => 'Comment deleted.',
        'best_marked' => 'The comment is now the best answer.',
        'best_cleared' => 'The best answer has been removed.',
    ],

    'empty' => [
        'heading' => 'No comments yet',
        'description' => 'Be the first to share your thoughts on this post.',
    ],

    'errors' => [
        'empty' => 'Write the comment text before posting it.',
    ],

    'notifications' => [
        'action' => 'View',
        'new_comment' => [
            'title' => ':name commented on your post',
            'body' => 'On the post “:title” in the :space space.',
        ],
        'new_reply' => [
            'title' => ':name replied to your comment',
            'body' => 'In the post “:title” in the :space space.',
        ],
        'best_answer' => [
            'title' => ':name chose your comment as the best answer',
            'body' => 'To the question “:title” in the :space space.',
        ],
    ],

];
