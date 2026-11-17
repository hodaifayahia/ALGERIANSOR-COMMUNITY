<?php

return [
    'empty' => 'No volunteering initiative is open at the moment.',
    'deleted_member' => 'Deleted member',

    'tabs' => [
        'label' => 'Volunteering page sections',
        'open' => 'Open initiatives',
        'mine' => 'My initiatives',
        'hours' => 'My hours',
    ],

    'stats' => [
        'approved' => 'Approved hours',
        'pending' => 'Hours awaiting approval',
        'hours_unit' => 'volunteer hours',
        'hours_value' => 'Hours: :hours',
    ],

    'widget' => [
        'heading' => 'Volunteer hours',
    ],

    'card' => [
        'joined' => 'You volunteer here',
        'dates' => 'Period',
        'unlimited' => 'No volunteer limit',
        'slots_left' => 'Places left: :count',
    ],

    'empty_open' => [
        'heading' => 'No open initiative right now',
        'description' => 'Volunteering initiatives open for sign-up in your institution will appear here.',
    ],
    'empty_mine' => [
        'heading' => 'You have not joined any initiative yet',
        'description' => 'Browse the open initiatives and sign up for the ones that suit you.',
    ],
    'empty_hours' => [
        'heading' => 'You have not logged any hours yet',
        'description' => 'Log your hours from the page of the initiative you volunteer in, for the supervisor to approve.',
    ],
    'empty_sessions' => 'No session is planned for this initiative yet.',

    'hours' => [
        'line' => 'Hours: :hours · :date',
        'session' => 'Session: :title',
        'note' => 'Supervisor’s note: :note',
        'initiative_gone' => 'Deleted initiative',
    ],

    'sections' => [
        'about' => 'About the initiative',
        'sessions' => 'Volunteering sessions',
        'my_hours' => 'My hours on this initiative',
        'practical' => 'Practical information',
    ],

    'actions' => [
        'sign_up' => 'Volunteer',
        'sign_up_description' => 'The supervisor will be told you joined; you can withdraw at any time.',
        'withdraw' => 'Withdraw from the initiative',
        'withdraw_description' => 'Your logged hours stay recorded, but you will not be able to log new ones.',
        'manage' => 'Manage the initiative',
        'log_hours' => 'Log volunteer hours',
        'delete_hour' => 'Delete these hours',
        'delete_hour_description' => 'These hours have not been approved yet; the entry will be permanently deleted.',
    ],

    'fields' => [
        'hours_help' => 'Maximum per entry: :max hours.',
        'no_session' => 'No specific session',
        'description_help' => 'Briefly describe what you did.',
    ],

    'toasts' => [
        'signed_up' => 'You joined the initiative, thank you!',
        'withdrew' => 'You withdrew from the initiative.',
        'hours_logged' => 'Your hours were sent to the supervisor for approval.',
        'hour_deleted' => 'Entry deleted.',
    ],

    'errors' => [
        'not_allowed' => 'You cannot do this.',
        'full' => 'This initiative has all the volunteers it needs.',
        'removed' => 'The supervisor removed you from this initiative; you cannot sign up again.',
        'not_volunteer' => 'You are not an active volunteer of this initiative.',
        'not_pending' => 'These hours were already reviewed and cannot change.',
        'note_required' => 'Give the volunteer the reason for the rejection.',
        'title' => 'The title is required and at most 160 characters.',
        'dates_order' => 'The end date cannot be before the start date.',
        'slots' => 'The number of volunteers needed must be at least one.',
        'supervisor' => 'The supervisor must be an active teacher of the institution.',
        'session_order' => 'A session must end after it starts.',
        'session_outside' => 'A session must fall within the initiative’s dates.',
        'date' => 'The date of the work is required.',
        'future' => 'Hours cannot be logged for a future date.',
        'outside_dates' => 'The date of the work must fall within the initiative’s dates.',
        'hours_cap' => 'Hours must be more than zero and at most :max per entry.',
        'description' => 'The description is required and at most :max characters.',
        'session_mismatch' => 'The chosen session does not belong to this initiative.',
    ],

    'resource' => [
        'sections' => [
            'details' => 'Initiative details',
            'schedule' => 'Period and sign-up',
        ],
        'supervisor_help' => 'A teacher of the institution who approves the volunteers’ hours. Leave empty for the administration to do it.',
        'slots_help' => 'Leave empty when the number of volunteers is not limited.',
        'columns' => [
            'volunteers' => 'Volunteers',
            'pending_hours' => 'Hours awaiting approval',
        ],
        'empty' => 'No volunteering initiative yet.',
        'sessions' => [
            'add' => 'Add a session',
            'added' => 'Session added.',
            'remove' => 'Delete the session',
            'remove_description' => 'Hours logged on this session stay, without the link to it.',
            'removed' => 'Session deleted.',
            'empty' => 'No session yet.',
        ],
        'volunteers' => [
            'remove' => 'Remove the volunteer',
            'remove_description' => 'This volunteer will not be able to sign up again; their approved hours stay recorded.',
            'removed' => 'Volunteer removed.',
            'empty' => 'No volunteer has signed up yet.',
        ],
        'hours' => [
            'approve' => 'Approve',
            'approved' => 'Hours approved.',
            'reject' => 'Reject the hours',
            'rejected' => 'Hours rejected.',
            'approve_selected' => 'Approve the selected hours',
            'approved_many' => 'Entries approved: :count',
            'empty' => 'No hours logged yet.',
        ],
    ],

    'notifications' => [
        'open' => 'View the initiative',
        'signed_up' => [
            'title' => 'New volunteer: :name',
            'body' => 'Joined the initiative “:initiative”.',
        ],
        'hours_submitted' => [
            'title' => 'Volunteer hours to approve from :name',
            'body' => 'Hours: :hours on the initiative “:initiative”.',
        ],
        'hours_approved' => [
            'title' => 'Your volunteer hours were approved',
            'body' => 'Hours approved: :hours on the initiative “:initiative”.',
        ],
        'hours_rejected' => [
            'title' => 'Your volunteer hours were not approved',
            'body' => 'Hours: :hours on the initiative “:initiative”. Supervisor’s note: :note',
        ],
    ],

];
