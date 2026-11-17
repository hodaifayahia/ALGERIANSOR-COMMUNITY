<?php

/*
 * Admin dashboard insights and the Reports page (Phase 9 contract §6.2, §8.1-8.2, §11). Owner: p9-insights.
 */
return [
    'kpis' => [
        'heading' => 'Activity indicators',
        'description' => 'Figures of the institution shown, over recent months.',
        'members' => 'Active members',
        'posts_30d' => 'Posts in the last 30 days',
        'events_held_30d' => 'Events held in 30 days',
        'attendance_30d' => 'Check-ins in 30 days',
        'volunteer_hours' => 'Approved volunteer hours',
        'projects_active' => 'Active projects',
        'certificates' => 'Certificates issued',
    ],
    'trends' => [
        'heading' => 'Activity trends',
        'description' => 'Monthly trends over the last twelve months.',
        'posts' => 'Posts',
        'check_ins' => 'Check-ins',
        'volunteer_hours' => 'Approved volunteer hours',
        'new_members' => 'New members',
        'month' => 'Month',
    ],
    'reports' => [
        'description' => 'Export the data of the institution shown as CSV or Excel; the files arrive in your notifications when ready.',
        'none' => 'No export is available to you at the moment.',
        'members' => [
            'title' => 'Members',
            'description' => 'Members, their account status and academic affiliation.',
        ],
        'attendance' => [
            'title' => 'Event attendance',
            'description' => 'Event registrations and check-in times.',
        ],
        'volunteer_hours' => [
            'title' => 'Volunteer hours',
            'description' => 'Hours declared per initiative and their approval status.',
        ],
        'projects' => [
            'title' => 'Projects',
            'description' => 'Student projects, their status and teams.',
        ],
        'certificates' => [
            'title' => 'Certificates',
            'description' => 'Certificates issued, verification codes and revocations.',
        ],
        'records' => [
            'attendance' => 'registrations',
            'volunteer_hours' => 'volunteer hours',
            'projects' => 'projects',
            'certificates' => 'certificates',
        ],
    ],
];
