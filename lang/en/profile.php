<?php

return [

    'subheading' => 'Keep your details and preferences up to date. Your profile is only visible as your visibility settings allow.',

    'sections' => [
        'identity' => [
            'heading' => 'Identity',
            'description' => 'Your photo, your name and how to reach you.',
        ],
        'academic' => [
            'heading' => 'Academic details',
            'description' => 'Your place at the university. The member type is set at registration.',
        ],
        'interests' => [
            'heading' => 'Interests and skills',
            'description' => 'What you care about and what you are good at, for suggestions that fit you.',
        ],
        'preferences' => [
            'heading' => 'Preferences',
            'description' => 'The interface language and who can see your profile.',
            'description_language_only' => 'The language of the interface and of your messages.',
        ],
        'password' => [
            'heading' => 'Password',
            'description' => 'Leave these fields empty if you do not want to change your password.',
        ],
    ],

    'fields' => [
        'avatar' => [
            'label' => 'Profile photo',
            'helper' => 'JPG, PNG or WebP, up to :size MB. You can crop it after choosing it.',
        ],
        'avatar_preset' => [
            'label' => 'Illustrated avatar',
            'helper' => 'Pick the avatar that represents you: it is shown everywhere as long as you have no profile photo. If you upload a photo, the photo is shown instead.',
            'option' => 'Avatar no. :number',
        ],
        'causes' => [
            'label' => 'Causes I care about',
            'helper' => 'Choose up to :max causes.',
            'counter' => ':count of :max chosen',
            'max_reached' => 'Limit reached: unselect a cause to choose another one.',
        ],
        'email' => [
            'helper' => 'If you change your email address, we will send a confirmation link to the new address. Your current address stays in use until you open that link.',
        ],
        'phone' => [
            'placeholder' => '0550 12 34 56',
            'helper' => 'Optional. An Algerian mobile number starting with 05, 06 or 07.',
        ],
        'institution' => [
            'helper' => 'The university through which you joined the platform. To change it, contact the programme team.',
        ],
        'member_type' => [
            'helper' => 'The member type is set at registration. To change it, contact the programme team.',
        ],
        'alumni_history' => [
            'text' => 'You graduated with the class of :year. Your study level, student number, faculty and department are kept as they were when you graduated and cannot be changed here.',
        ],
        'department' => [
            'choose_faculty_first' => 'Choose a faculty first',
        ],
        'employee_id' => [
            'helper' => 'Optional.',
        ],
        'bio' => [
            'helper' => 'A few lines about you and what drives you (up to :max characters).',
        ],
        'skills' => [
            'placeholder' => 'Add a skill and press Enter',
            'helper' => 'Up to :max skills, for example: graphic design or event planning.',
        ],
        'locale' => [
            'helper' => 'The platform is shown in this language, and your emails and notifications use it too.',
        ],
        'visibility' => [
            'helper' => 'Controls who sees your profile in the talent directory and in spaces.',
        ],
        'password' => [
            'label' => 'New password',
            'helper' => 'At least 10 characters, with upper-case and lower-case letters and numbers.',
        ],
        'password_confirmation' => [
            'label' => 'Confirm the new password',
        ],
        'current_password' => [
            'label' => 'Current password',
            'helper' => 'Needed to change your password or your email address.',
        ],
    ],

    'causes' => [
        'groups' => [
            'local' => [
                'heading' => 'Local causes of your university',
                'description' => 'Causes rooted in the life of your university and its region.',
            ],
            'sdg' => [
                'heading' => 'Sustainable Development Goals',
                'description' => 'The 17 goals adopted by the United Nations.',
            ],
        ],
        'sdg_badge' => 'SDG :number',
    ],

    'validation' => [
        'causes_max' => 'You can choose up to :max causes.',
        'name_ar_script' => 'Write your full name in Arabic script.',
        'name_latin_script' => 'Write your full name in Latin script.',
        'phone' => 'Enter a valid Algerian mobile number, for example 0550123456.',
        'department_faculty' => 'The selected department does not belong to the selected faculty.',
        'identifier' => 'Only Latin letters, digits, dashes and slashes are allowed, from 2 to 32 characters.',
        'skills_max' => 'You can add up to :max skills.',
        'email_domain' => 'The email address must belong to one of the allowed domains of :institution.',
    ],

    'notifications' => [
        'saved' => 'Your profile has been saved',
    ],

    /*
    | Suggestions offered while typing skills (members may type any other skill).
    */
    'skill_suggestions' => [
        'Communication',
        'Teamwork',
        'Leadership',
        'Project management',
        'Event planning',
        'Graphic design',
        'Photography',
        'Content writing',
        'Translation',
        'Programming',
        'Data analysis',
        'Public speaking',
        'Tutoring',
        'First aid',
    ],

];
