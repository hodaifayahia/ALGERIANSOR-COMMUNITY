<?php

return [

    /*
    | Community — posts and feed (Phase 4). Owner: p4-posts.
    */

    'heading' => 'Posts',

    'feed' => [
        'subheading' => 'Follow the discussions of your spaces and share your questions and experiences with members of your institution.',
        'tabs_label' => 'Community tabs',
        'type_filter' => 'Post type',
        'all_types' => 'All types',
        'load_more' => 'Load more',
        'new_posts' => 'New posts: :count — click to show',
        'browse_spaces' => 'Browse spaces',
        'empty' => [
            'latest' => [
                'heading' => 'No posts yet',
                'description' => 'Join an open space or create the first post to start the conversation.',
            ],
            'popular' => [
                'heading' => 'No popular posts this week',
                'description' => 'The most active posts of the last seven days appear here.',
            ],
            'spaces' => [
                'heading' => 'No posts in your spaces',
                'description' => 'Join spaces you care about to see their posts here.',
            ],
            'saved' => [
                'heading' => 'No saved posts yet',
                'description' => 'Save the posts you want to come back to and you will find them here.',
            ],
            'space' => [
                'heading' => 'No posts in this space yet',
                'description' => 'Be the first to start the conversation.',
            ],
        ],
    ],

    'fields' => [
        'space' => 'Space',
        'type' => 'Post type',
        'title' => 'Title',
        'body' => 'Text',
        'link_url' => 'Link',
        'attachments' => 'Attachments',
        'poll_options' => 'Poll options',
        'poll_option' => 'Option',
        'poll_allows_multiple' => 'Allow several choices',
        'poll_closes_at' => 'Voting ends',
    ],

    'help' => [
        'resource' => 'Add a link or at least one file.',
        'attachments' => 'Maximum number of files: :count; maximum size per file (MB): :size. Accepted formats: PDF, DOCX, PPTX, XLSX, ODT and JPEG, PNG, WEBP images.',
        'poll_locked' => 'Options can no longer be changed after the first vote.',
        'poll_closes_at' => 'Optional. Maximum duration (days): :days.',
    ],

    'composer' => [
        'heading' => 'New post',
        'edit_heading' => 'Edit post',
    ],

    'actions' => [
        'create' => 'New post',
        'publish' => 'Publish',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'delete_heading' => 'Delete post',
        'delete_description' => 'The post and its comments will be removed from the space. Do you want to continue?',
        'add_option' => 'Add option',
        'pin' => 'Pin to the top of the space',
        'unpin' => 'Unpin',
        'close_comments' => 'Close comments',
        'open_comments' => 'Reopen comments',
        'save' => 'Save post',
        'unsave' => 'Remove from saved',
        'vote' => 'Vote',
        'change_vote' => 'Change my vote',
        'more' => 'More actions',
        'open_post' => 'Open post',
    ],

    'card' => [
        'pinned' => 'Pinned',
        'comments' => 'Comments: :count',
        'comments_closed' => 'Comments closed',
        'in_space' => 'In the :space space',
        'attachments' => 'Attachments',
        'open_link' => 'Open link',
        'download' => 'Download :name',
    ],

    'poll' => [
        'votes_total' => 'Votes: :count',
        'closes_at' => 'Voting ends on :date',
        'closed' => 'Voting has ended',
        'results_after_vote' => 'Results appear after you vote.',
        'multiple_hint' => 'You can choose several options.',
        'your_choice' => 'Your choice',
        'anonymous' => 'Voting is anonymous.',
    ],

    'reactions' => [
        'label' => 'Reactions',
    ],

    'notifications' => [
        'created' => 'Your post is published',
        'updated' => 'Changes saved',
        'deleted' => 'Post deleted',
        'saved' => 'Post added to your saved posts',
        'unsaved' => 'Post removed from your saved posts',
        'voted' => 'Your vote is recorded',
        'pinned' => 'Post pinned to the top of the space',
        'unpinned' => 'Post unpinned',
        'comments_closed' => 'Comments closed on the post',
        'comments_opened' => 'Comments reopened on the post',
    ],

    'errors' => [
        'pin_limit' => 'The space has reached the maximum number of pinned posts (:max). Unpin another post first.',
        'pin_hidden' => 'A hidden post cannot be pinned.',
        'invalid_vote' => 'Choose a valid option of the poll.',
        'poll_options_count' => 'Invalid number of poll options: minimum :min, maximum :max, without duplicates.',
        'poll_deadline' => 'Voting must end in the future; maximum duration (days): :days.',
    ],

];
