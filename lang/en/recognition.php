<?php

/*
| Recognition: points, badges, leaderboard (Phase 8, owner p8-recognition).
*/

return [

    'placeholder' => [
        'heading' => 'Achievements coming soon',
        'description' => 'This page will be available soon.',
    ],

    'sources' => [
        'event_attended' => 'Event attended: :subject',
        'volunteer_hours' => 'Approved volunteer hours: :subject',
        'project_accepted' => 'Project accepted: :subject',
        'best_answer' => 'Best answer',
        'manual' => 'Manual adjustment: :reason',
    ],

    'reason' => 'Reason',

    'points_value' => 'Points: :count',

    'widget' => [
        'heading' => 'My achievements',
        'points' => 'My points',
        'points_month' => 'This month: :count',
        'rank' => 'My rank in the institution',
        'rank_value' => 'Rank :rank',
        'not_ranked' => 'Not ranked yet',
        'badges' => 'My badges',
        'badges_none' => 'No badge yet',
    ],

    'achievements' => [
        'points_all' => 'Total points',
        'points_month' => 'Points this month',
        'rank' => 'Rank in the institution',
        'not_ranked' => 'Earn your first points to appear on the leaderboard.',
        'earned_heading' => 'My badges',
        'earned_empty' => 'No badge yet. Take part in events and initiatives to earn your first badges.',
        'awarded_on' => 'Earned on :date',
        'locked_heading' => 'Badges to earn',
        'locked_empty' => 'You have earned every available badge. Well done!',
        'progress' => 'Progress: :value of :threshold',
        'ledger_heading' => 'Latest points',
        'ledger_empty' => 'No points yet.',
    ],

    'leaderboard' => [
        'description' => 'Students of the institution ranked by the points they earned.',
        'anonymous' => 'Member',
        'you' => 'You',
        'rank' => 'Rank',
        'member' => 'Member',
        'points' => 'Points',
        'institution' => 'Institution',
        'empty' => 'No ranking for this period yet.',
        'your_rank' => 'Your rank: :rank',
        'not_ranked' => 'You are not ranked for this period yet.',
    ],

    'badges' => [
        'sections' => [
            'details' => 'Badge',
            'texts' => 'Name and description',
            'rule' => 'Award rule',
        ],
        'rule_help' => 'The badge is awarded automatically when the threshold is reached. Leave the metric and threshold empty for a badge awarded manually only.',
        'key_help' => 'A fixed identifier in lowercase Latin letters, digits and underscores.',
        'manual_only' => 'Manual',
        'holders' => 'Holders',
        'holders_count' => 'Holders',
        'holders_empty' => 'Nobody holds this badge yet.',
        'automatic' => 'Automatic',
        'colors' => [
            'primary' => 'Primary',
            'success' => 'Green',
            'warning' => 'Orange',
            'danger' => 'Red',
            'info' => 'Blue',
            'gray' => 'Grey',
        ],
        'actions' => [
            'award' => 'Award badge',
            'revoke' => 'Revoke badge',
            'revoke_description' => 'The badge will be taken back from this member and the action recorded in the activity log.',
        ],
        'toasts' => [
            'awarded' => 'Badge awarded.',
            'revoked' => 'Badge revoked.',
        ],
    ],

    'points' => [
        'adjust' => 'Adjust points',
        'points_help' => 'A positive number adds points, a negative one removes them.',
        'adjusted' => 'Adjustment recorded.',
        'empty' => 'No points entries yet.',
    ],

    'notifications' => [
        'open' => 'View my achievements',
        'badge_earned' => [
            'title' => 'New badge earned',
            'body' => 'Congratulations! You earned the “:badge” badge.',
        ],
    ],

    'errors' => [
        'module_off' => 'Points and badges are turned off.',
        'reason_required' => 'A reason is required.',
        'zero_points' => 'The number of points must not be zero.',
        'already_awarded' => 'This member already holds the badge.',
        'not_awarded' => 'This member does not hold this badge.',
        'other_institution' => 'This member belongs to another institution.',
        'invalid_member' => 'Choose a member from the list.',
    ],

];
