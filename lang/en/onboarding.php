<?php

return [

    'title' => 'Set up your account',

    'welcome' => [
        'heading' => 'Welcome to the platform',
        'description' => 'Four quick steps to make the platform yours: your photo, the causes you care about, a preview of the spaces to come, then your first action.',
        'greeting' => 'Hi :name!',
        'duration' => 'It takes about two minutes, and you can change everything later.',
    ],

    'wizard_label' => 'Account setup steps',

    'steps' => [
        'photo' => [
            'label' => 'Your photo',
            'description' => 'Optional',
            'heading' => 'Add a profile photo',
            'text' => 'A photo helps your teachers and classmates recognise you in spaces and initiatives. This step is optional: you can add a photo later from your profile.',
            'privacy_note' => 'Before it is shown, your photo is re-compressed and stripped of its metadata (such as your location). It is only visible as your profile visibility settings allow.',
        ],
        'interests' => [
            'label' => 'Your interests',
            'description' => '1 to :max',
            'heading' => 'Which causes do you care about?',
            'text' => 'Choose at least one cause and up to :max. We will use them to suggest spaces, initiatives and events that suit you.',
        ],
        'spaces' => [
            'label' => 'Spaces',
            'description' => 'A preview of what’s next',
            'badge' => 'Coming soon',
            'heading' => 'Spaces are on their way',
            'text' => 'Spaces are small communities where students and teachers come together around a cause or a project: teacher reflections, discussions, questions and answers, and actions on the ground. They open in the next stage of the platform, and we will then suggest three of them to you.',
            'suggestions' => [
                'heading' => 'Our suggestions will start from your interests',
                'text' => 'When spaces open, we will pick three spaces linked to the causes below and let you know.',
                'interests_label' => 'The causes you chose',
                'no_interests' => 'You have not chosen any cause yet. Go back to the previous step to tell us what you care about.',
                'slot' => 'Suggested space :number — available when spaces open',
            ],
            'teacher' => [
                'heading' => 'As a teacher, you will create your own space',
                'text' => 'You will be able to create a space for your students, publish your reflections, run polls and questions, and guide the initiatives you supervise.',
            ],
            'student' => [
                'discuss' => 'Share ideas with your classmates and teachers.',
                'learn' => 'Read teacher reflections and ask your questions.',
                'act' => 'Join actions on the ground and prove your impact.',
            ],
        ],
        'first_action' => [
            'label' => 'Your first action',
            'description' => 'Start here',
            'heading' => 'Where would you like to start?',
            'text' => 'Pick your first action: we save your setup, then take you straight there.',
            'finish_hint' => 'Or select “Finish setup” to go to your home page.',
        ],
    ],

    'first_actions' => [
        'profile' => [
            'student' => [
                'title' => 'Complete your profile',
                'description' => 'Add a short bio and your skills so teachers can invite you to the initiatives that suit you.',
            ],
            'teacher' => [
                'title' => 'Complete your academic profile',
                'description' => 'Check your faculty and department, and add a few words about what you teach and research.',
            ],
            'cta' => 'Go to my profile',
        ],
        'security' => [
            'title' => 'Secure your account',
            'description' => 'Turn on two-factor authentication to protect your account even if someone learns your password. Optional, but recommended.',
            'cta' => 'Turn on two-factor authentication',
        ],
        'programme' => [
            'title' => 'Discover the programme',
            'student' => [
                'description' => 'Find out what the Algerian Social Responsibility programme offers you: learning, action on the ground and verified recognition.',
            ],
            'teacher' => [
                'description' => 'Find out about the Algerian Social Responsibility programme and how to guide your students from idea to impact.',
            ],
            'cta' => 'Discover the programme',
        ],
        'done' => 'Done',
    ],

    'actions' => [
        'next' => 'Next',
        'previous' => 'Back',
        'finish' => 'Finish setup',
        'skip' => [
            'label' => 'Skip for now',
            'modal' => [
                'heading' => 'Skip the setup?',
                'description' => 'Your choices in these steps will not be saved and this wizard will not be shown again. You can add your photo and interests at any time from your profile.',
                'confirm' => 'Yes, skip',
                'cancel' => 'Continue the setup',
            ],
        ],
    ],

    'notifications' => [
        'finished' => [
            'title' => 'Your account is ready',
            'body' => 'Welcome to the social responsibility community! Your next steps are waiting on your home page.',
        ],
        'skipped' => [
            'title' => 'Setup skipped',
            'body' => 'You can complete your profile and choose your interests at any time from the Profile page.',
        ],
    ],

    'validation' => [
        'causes_required' => 'Choose at least one cause to continue.',
    ],

];
