<?php

return [
    'empty' => 'No upcoming events for now.',

    'formats' => [
        'datetime' => 'l j F Y, H:i',
        'short' => 'j F, H:i',
    ],

    'common' => [
        'deleted_member' => 'Deleted member',
    ],

    'page' => [
        'tabs_label' => 'Filter events',
        'tabs' => [
            'upcoming' => 'Upcoming events',
            'mine' => 'My events',
            'past' => 'Past events',
        ],
        'empty' => [
            'upcoming' => 'No upcoming events for now.',
            'mine' => 'You have not registered for any upcoming event yet.',
            'past' => 'No past events you took part in.',
        ],
        'empty_help' => 'Check back here: new events are published as soon as they are announced.',
        'organiser_badge' => 'I organise it',
        'no_capacity' => 'Unlimited seats',
        'seats_left' => 'Seats left: :count',
    ],

    'view' => [
        'cancelled_banner' => 'This event was cancelled.',
        'draft_banner' => 'This event is an unpublished draft that members cannot see.',
        'details' => 'Event details',
        'when' => 'When',
        'registration' => 'Registration',
        'waitlist_position' => 'Your place on the waiting list: :position',
        'registration_closed' => 'Registration for this event is closed.',
        'ticket' => 'Your ticket',
        'ticket_qr' => 'QR code of your ticket',
        'checked_in' => 'You are checked in',
        'organiser' => 'Follow-up and attendance',
        'counts' => [
            'registered' => 'Registered',
            'waitlisted' => 'Waiting list',
            'checked_in' => 'Checked in',
        ],
    ],

    'actions' => [
        'register' => 'Register',
        'join_waitlist' => 'Join the waiting list',
        'cancel_registration' => 'Cancel my registration',
        'cancel_registration_confirm' => 'Your seat will be offered to someone else. Cancel your registration?',
        'publish' => 'Publish the event',
        'publish_confirm' => 'Members of the institution will see the event and registration will open. Publish it?',
        'cancel_event' => 'Cancel the event',
        'cancel_event_confirm' => 'Every registrant will be notified and this cannot be undone. Cancel the event?',
        'check_in_page' => 'Check-in',
        'check_in' => 'Check in',
        'undo_check_in' => 'Undo check-in',
        'remove_registration' => 'Cancel registration',
        'remove_registration_confirm' => 'This member’s registration will be cancelled and the seat offered to the waiting list. Continue?',
        'export' => 'Export the attendance list',
        'edit' => 'Edit the event',
    ],

    'toasts' => [
        'registered' => 'You are registered for the event.',
        'waitlisted' => 'You are on the waiting list; we will let you know if a seat frees up.',
        'registration_cancelled' => 'Your registration was cancelled.',
        'published' => 'The event was published.',
        'cancelled' => 'The event was cancelled and registrants were notified.',
        'checked_in' => 'Checked in.',
        'check_in_undone' => 'The check-in was undone.',
        'registration_removed' => 'The member’s registration was cancelled.',
    ],

    'errors' => [
        'not_allowed' => 'You are not allowed to do this.',
        'rate_limited' => 'Too many attempts in a short time. Try again in :seconds seconds.',
        'institution_required' => 'Choose the institution.',
        'title_invalid' => 'Enter a title within the allowed length.',
        'starts_required' => 'Set the start date.',
        'ends_after_starts' => 'The end date must be after the start date.',
        'deadline_before_start' => 'The registration deadline cannot be after the start date.',
        'location_required' => 'Set the place of the event.',
        'link_required' => 'Enter a valid participation link starting with https://.',
        'cancelled' => 'This event was cancelled.',
        'not_draft' => 'This event is already published or cancelled.',
        'already_started' => 'This event has started.',
        'already_ended' => 'This event has ended.',
        'already_registered' => 'You are already registered for this event.',
        'full' => 'All seats are taken and there is no waiting list.',
        'unknown_ticket' => 'This ticket code is invalid or belongs to another event.',
        'ticket_waitlisted' => 'This ticket’s holder is on the waiting list and has no seat.',
        'ticket_cancelled' => 'The registration of this ticket was cancelled.',
        'already_checked_in' => 'This ticket’s holder is already checked in (at :time).',
        'not_checked_in' => 'This member is not checked in.',
        'cannot_remove' => 'This registration cannot be cancelled.',
    ],

    'form' => [
        'sections' => [
            'details' => 'Event details',
            'schedule' => 'Schedule',
            'registration' => 'Registration',
        ],
        'online_url_help' => 'Only registrants see the link.',
        'deadline_help' => 'Leave empty to keep registration open until the start.',
        'capacity_help' => 'Leave empty for unlimited seats.',
        'is_public_help' => 'Once published, the event is listed on the public site’s Events page.',
    ],

    'table' => [
        'seats' => 'Seats taken',
        'waitlist' => 'Waiting list',
        'public' => 'On the public site',
        'more_actions' => 'More actions',
        'empty_heading' => 'No events',
        'empty_description' => 'Create an event, then publish it so members can register.',
    ],

    'registrations' => [
        'title' => 'Registrations',
        'registered_at' => 'Registered at',
        'empty_heading' => 'No registrations',
        'empty_description' => 'Members’ registrations appear here once the event is published.',
    ],

    'check_in' => [
        'heading' => 'Check in a participant',
        'help' => 'Scan the ticket’s QR code with the phone camera or type the code, then confirm.',
        'confirm' => 'Confirm attendance',
        'success' => ':name is checked in.',
        'progress' => 'Checked in: :checked of :total',
        'checked' => 'Checked in',
        'expected' => 'Not arrived yet',
        'undo_confirm' => 'Undo this member’s check-in?',
        'none_checked' => 'Nobody is checked in yet.',
        'none_expected' => 'Every registrant is checked in.',
    ],

    'export' => [
        'columns' => [
            'name' => 'Name',
            'email' => 'Email address',
            'status' => 'Registration status',
            'registered_at' => 'Registered at',
            'checked_in_at' => 'Checked in at',
        ],
    ],

    'widget' => [
        'heading' => 'My upcoming events',
        'all' => 'All events',
        'empty' => 'No upcoming events in your schedule.',
    ],

    'notifications' => [
        'open' => 'View the event',
        'registered' => [
            'title' => 'You are registered for “:event”',
            'body' => 'When: :date. Your ticket is on the event page.',
        ],
        'waitlisted' => [
            'title' => 'You are on the waiting list for “:event”',
            'body' => 'When: :date. We will let you know if a seat frees up.',
        ],
        'promoted' => [
            'title' => 'A seat freed up for you at “:event”',
            'body' => 'You moved from the waiting list to the registrants. When: :date.',
        ],
        'reminder' => [
            'title' => 'Reminder: “:event” is coming up',
            'body' => 'When: :date. Do not forget your ticket.',
        ],
        'cancelled' => [
            'title' => '“:event” was cancelled',
            'body' => 'It was planned for :date. We apologise.',
        ],
    ],
];
