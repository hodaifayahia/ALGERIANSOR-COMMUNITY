<?php

return [

    'greeting' => [
        'morning' => 'Good morning, :name',
        'afternoon' => 'Good afternoon, :name',
        'evening' => 'Good evening, :name',
    ],

    /*
    | Seed → Palm → Oasis: levels and points arrive with the recognition programme (Phase 9).
    */
    'level' => [
        'chip' => 'Your level: :level',
        'heading' => 'Your journey in the programme',
        'description' => 'Your journey starts as a “Seed”, then grows into a “Palm” and an “Oasis” as you take action. Points and badges arrive soon with the recognition programme.',
        'journey_label' => 'Journey levels',
        'current' => 'your current level',
        'locked' => 'unlocks later',
        'levels' => [
            'seed' => 'Seed',
            'palm' => 'Palm',
            'oasis' => 'Oasis',
        ],
    ],

    'completion' => [
        'heading' => 'Profile completion',
        'description' => 'A complete profile helps us suggest what suits you and makes it easier for teachers to invite you to initiatives.',
        'teacher_description' => 'A complete profile helps students get to know you and makes it easier for them to join your spaces.',
        'short' => 'Profile complete',
        'count' => ':done of :total steps',
        'ring_label' => 'Profile completion rate',
        'ring_caption' => 'complete',
    ],

    'checklist' => [
        'status' => [
            'done' => 'done',
            'pending' => 'to do',
            'optional' => 'Optional',
        ],
        'items' => [
            'photo' => [
                'label' => 'Add a profile photo',
                'description' => 'So your classmates and teachers recognise you.',
                'action' => 'Add a photo',
            ],
            'interests' => [
                'label' => 'Choose your interests',
                'description' => 'At least one cause, for suggestions that fit you.',
                'action' => 'Choose causes',
            ],
            'about' => [
                'label' => 'Introduce yourself',
                'description' => 'A short bio and at least one skill.',
                'action' => 'Write a bio',
            ],
            'academic' => [
                'label' => 'Complete your academic details',
                'description' => 'Your faculty and department.',
                'action' => 'Complete',
            ],
            'two_factor' => [
                'label' => 'Turn on two-factor authentication',
                'description' => 'Extra protection for your account.',
                'action' => 'Turn on',
            ],
        ],
    ],

    'interests' => [
        'heading' => 'Your interests',
        'description' => 'The causes you chose: our suggestions start from them.',
        'edit' => 'Edit my interests',
        'empty' => [
            'heading' => 'No causes chosen yet',
            'description' => 'Choose the causes you care about to get suggestions that fit you.',
        ],
    ],

    'next' => [
        'heading' => 'Your next steps',
        'description' => 'What you can do on the platform right now.',
        'items' => [
            'profile' => [
                'title' => 'Complete your profile',
                'description' => 'A photo, a bio and your skills: three steps to a clearer profile.',
                'cta' => 'Complete my profile',
            ],
            'profile_teacher' => [
                'title' => 'Complete your academic profile',
                'description' => 'Check your faculty and department, and tell your students about your fields of interest.',
                'cta' => 'Complete my profile',
            ],
            'security' => [
                'title' => 'Secure your account',
                'description' => 'Turn on two-factor authentication to protect your account even if your password leaks.',
                'cta' => 'Turn on two-factor authentication',
            ],
            'privacy' => [
                'title' => 'Your data, your choice',
                'description' => 'Download a copy of your data or choose who sees your profile.',
                'cta' => 'Manage my privacy',
            ],
            'programme' => [
                'title' => 'Discover the programme',
                'description' => 'Learn it, live it, prove it: what the programme offers you.',
                'cta' => 'Read more',
            ],
        ],
    ],

    'teasers' => [
        'badge' => 'Coming soon',
        'student' => [
            'heading' => 'Coming soon to the platform',
            'description' => 'These sections are being prepared and will appear here as soon as they open.',
            'items' => [
                'spaces' => [
                    'title' => 'Spaces and clubs',
                    'description' => 'Join communities around your interests and take part in discussions and teacher reflections.',
                    'cta' => 'Browse spaces',
                ],
                'events' => [
                    'title' => 'Events',
                    'description' => 'Workshops, campaigns and field meetups, with registration and an entry ticket.',
                ],
                'initiatives' => [
                    'title' => 'Initiatives and volunteering',
                    'description' => 'Take part in actions on the ground and log your verified volunteer hours.',
                ],
                'projects' => [
                    'title' => 'Projects',
                    'description' => 'Propose a social responsibility project, on your own or with your team.',
                ],
            ],
        ],
        'teacher' => [
            'heading' => 'Your upcoming teaching tools',
            'description' => 'We are preparing tools to help you guide your students; they will appear here one by one.',
            'items' => [
                'spaces' => [
                    'title' => 'My spaces',
                    'description' => 'Create a space for your students and run it your way.',
                    'cta' => 'Manage my spaces',
                ],
                'reflections' => [
                    'title' => 'Reflections',
                    'description' => 'Publish your reflections and share your experience with your students.',
                    'cta' => 'See reflections',
                ],
                'announcements' => [
                    'title' => 'Announcements',
                    'description' => 'Send announcements to your spaces, your faculty or a study level, and see who has read them.',
                ],
                'events' => [
                    'title' => 'Events and attendance',
                    'description' => 'Organise your events and check attendees in by scanning a QR code.',
                ],
                'hours' => [
                    'title' => 'Volunteer hours to verify',
                    'description' => 'Review and verify the volunteer hours your students log.',
                ],
                'reviews' => [
                    'title' => 'Project reviews',
                    'description' => 'Assess student projects with a clear rubric and guide them.',
                ],
            ],
        ],
    ],

    'programme' => [
        'description' => 'A programme led by the University of Ghardaïa in partnership with ALGERIANSOR COMMUNITY to make social responsibility an everyday practice for students, teachers and staff.',
        'pillars' => [
            'learn' => [
                'title' => 'Learn',
                'description' => 'Understand social responsibility through reflections, workshops and awareness content.',
            ],
            'act' => [
                'title' => 'Act',
                'description' => 'Get involved in initiatives and field events in Ghardaïa and beyond.',
            ],
            'prove' => [
                'title' => 'Prove',
                'description' => 'Earn verified volunteer hours, certificates and badges that show your impact.',
            ],
        ],
    ],

    'teacher' => [
        'placement' => [
            'heading' => 'Your faculty and department',
            'description' => 'Your academic home, as your students see it.',
            'missing_department' => 'No department set',
            'member_since' => 'Member since',
            'edit' => 'Edit my academic details',
            'empty' => [
                'heading' => 'No faculty set yet',
                'description' => 'Add your faculty and department so your students can find you.',
            ],
        ],
    ],

];
