<?php

/*
| Alumni (ADR-045): graduation actions of the users resource, refusal reasons, the alumni card of the student hub
| and the graduation notification. Platform mechanics only (contract §7.7): no numbers, dates or commitments.
*/

return [

    'actions' => [
        'graduate' => [
            'label' => 'Record graduation',
            'bulk_label' => 'Record graduation of selected',
            'modal_heading' => 'Record the graduation of :name',
            'modal_description' => 'The member becomes an alumnus and keeps their account, their hub and their academic history (faculty, department, level and student number). You can revert this later.',
            'bulk_modal_heading' => 'Record the graduation of the selected students',
            'bulk_modal_description' => 'Each selected student becomes an alumnus with the same graduation year and keeps their account, hub and academic history. Accounts that are not students, or that you do not manage, are skipped.',
            'year_help' => 'The year in which the student completed their studies.',
            'submit' => 'Record graduation',
            'success' => 'Graduation recorded.',
            'refused' => 'Graduation not recorded',
            'bulk_success' => 'Graduations recorded: :count.',
            'bulk_partial' => 'Graduations recorded: :graduated. Accounts skipped: :skipped.',
            'bulk_none' => 'No graduation recorded: none of the selected accounts is a student whose account you manage.',
            'bulk_skipped_help' => 'Only students who are not deleted and whose accounts you manage can be graduated; the other accounts were left unchanged.',
        ],
        'revert' => [
            'label' => 'Revert graduation',
            'modal_heading' => 'Revert the graduation of :name?',
            'modal_description' => 'The member becomes a student again and the graduation year is cleared. Their academic history does not change, and they are not notified.',
            'submit' => 'Revert graduation',
            'success' => 'Graduation reverted: the member is a student again.',
            'refused' => 'Graduation not reverted',
        ],
    ],

    'refused' => [
        'not_student' => 'Only students can be graduated.',
        'deleted' => 'A deleted account cannot be graduated.',
        'year_out_of_range' => 'Choose a graduation year between :earliest and :latest.',
        'not_alumni' => 'This member is not an alumnus, so there is no graduation to revert.',
    ],

    'card' => [
        'heading' => 'Alumni since :year',
        'heading_without_year' => 'Alumni status',
        'description' => 'Your graduation is recorded. You keep your account and your hub as before.',
        'history' => [
            'heading' => 'Your history is kept',
            'description' => 'Your academic details stay on your profile as a record of your studies.',
            'level' => 'Level at graduation',
        ],
        'later' => [
            'heading' => 'What alumni will be able to do',
            'description' => 'Features planned for alumni, coming in a later version of the platform.',
            'badge' => 'In a later version',
            'items' => [
                'mentoring' => [
                    'title' => 'Mentoring',
                    'description' => 'Share your experience by mentoring students.',
                ],
                'opportunities' => [
                    'title' => 'Posting opportunities',
                    'description' => 'Post internship, volunteering and job opportunities for students.',
                ],
                'spaces' => [
                    'title' => 'Alumni spaces',
                    'description' => 'Stay in touch with your classmates in spaces for alumni.',
                ],
            ],
        ],
        'profile_link' => 'View my profile',
    ],

    'notifications' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        'graduated' => [
            'subject' => 'Your graduation is recorded — :app',
            'title' => 'Your graduation is recorded',
            'body' => 'Your account now shows alumni status, class of :year. Your history and your hub stay the same.',
            'line' => 'Your graduation has been recorded on the platform, class of :year: your account now shows alumni status.',
            'history' => 'Your academic history (faculty, department, level and student number) stays on your profile, and you keep using your hub with the same account.',
            'later' => 'Features for alumni, such as mentoring, posting opportunities and alumni spaces, will come in a later version of the platform.',
            'action' => 'Open my hub',
            'outro' => 'If this is a mistake, please contact the administrators of your institution.',
        ],
    ],

];
