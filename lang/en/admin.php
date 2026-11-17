<?php

return [

    /*
    | Shared words of the admin panel.
    */
    'common' => [
        'yes' => 'Yes',
        'no' => 'No',
        'more_actions' => 'More actions',
        'copied' => 'Copied',
        'not_set' => 'Not set',
        'not_applicable' => 'Not applicable',
        'none' => 'None',
        'list_separator' => ', ',
    ],

    /*
    | Field labels shared by the translatable resources.
    */
    'fields' => [
        'name' => 'Name',
        'translated' => ':field (:language)',
        'translation_missing' => 'Translation not added yet',
        'translations_help' => 'Arabic is required. French and English are optional: Arabic is shown wherever a translation is missing.',
    ],

    'users' => [
        'navigation_badge_tooltip' => 'Accounts awaiting approval',
        'search_placeholder' => 'Search by name, email or student ID',
        'activity_empty' => 'No activity has been recorded for this account yet.',

        'sections' => [
            'identity' => 'Identity',
            'identity_description' => 'The name shown on the platform and on certificates, in Arabic and Latin script.',
            'account' => 'Account and access',
            'university' => 'University details',
            'university_description' => 'The member’s status at the university, faculty, department and public profile details.',
            'causes' => 'Causes they care about',
            'causes_description' => 'Up to :max causes can be chosen.',
            'status' => 'Account status',
            'security' => 'Sign-in and consent',
            'activity' => 'Activity log',
        ],

        'fields' => [
            'primary_role' => 'Primary role',
            'primary_role_help' => 'Sets the member’s space: administration, teacher space or student space.',
            'own_role_help' => 'You cannot change your own role.',
            'admin_role_help' => 'Only national administrators assign the administrator roles and the media cell.',
            'partner_role_help' => 'Partner accounts keep this role: it is given only when a partner application is approved.',
            'institution_help' => 'The institution the member belongs to. National administrators have none.',
            'no_institution' => 'No institution (national account)',
            'alumni_type_help' => 'Graduated member: the type changes only through the graduation actions.',
            'media_cell' => 'Member of the media and communication cell',
            'media_cell_help' => 'Additional role giving access to the admin panel to manage the cell’s content.',
            'email_verified' => 'Email address verified',
            'email_verified_help' => 'Members can only enter their space once their email address is verified.',
            'password_help' => 'Leave empty to send the member a link to choose their own password.',
            'status_help' => 'The status changes through the Approve, Reject, Suspend and Reactivate buttons on the member page, so the reason is recorded and the member is informed.',
            'department_help' => 'Choose the faculty first.',
            'phone_help' => 'Ten-digit Algerian mobile number starting with 05, 06 or 07.',
            'skills_help' => 'Up to :max skills. Press Enter after each one.',
            'causes' => 'Causes',
            'registered_at' => 'Registered',
            'two_factor' => 'Two-factor authentication',
            'no_role' => 'No role',
            'never_signed_in' => 'Never signed in',
            'not_onboarded' => 'Onboarding not completed yet',
            'no_causes' => 'No causes chosen yet.',
        ],

        'columns' => [
            'avatar_alt' => 'Profile photo of :name',
            'verified' => 'Email',
            'verified_yes' => 'Email address verified',
            'verified_no' => 'Email address not verified',
            'two_factor' => '2FA',
            'two_factor_yes' => 'Two-factor authentication enabled',
            'two_factor_no' => 'Two-factor authentication disabled',
        ],

        'filters' => [
            'verified' => 'Email verification',
            'verified_true' => 'Verified',
            'verified_false' => 'Not verified',
        ],

        'tabs' => [
            'all' => 'All',
            'pending' => 'Awaiting approval',
            'teachers' => 'Teachers',
            'students' => 'Students',
            'staff' => 'Staff',
            'alumni' => 'Alumni',
            'suspended' => 'Suspended accounts',
        ],

        'actions' => [
            'approve' => [
                'label' => 'Approve',
                'modal_heading' => 'Approve the account of :name',
                'modal_description' => 'The account becomes active and its owner is notified on the platform and by email.',
                'submit' => 'Approve account',
                'success' => 'Account approved.',
                'bulk_label' => 'Approve selected',
                'bulk_modal_heading' => 'Approve the selected accounts',
                'bulk_modal_description' => 'The selected accounts that are still pending are approved and their owners notified.',
                'bulk_success' => 'Selected accounts approved.',
                'bulk_partial' => ':success of :total approved. The others are not pending.',
                'bulk_none' => 'No account approved: none of the selected accounts is pending.',
            ],
            'reject' => [
                'label' => 'Reject',
                'modal_heading' => 'Reject the request of :name',
                'modal_description' => 'The applicant will not be able to sign in and receives a message stating the reason.',
                'submit' => 'Reject request',
                'reason' => 'Reason for rejection',
                'reason_help' => 'This text is sent to the applicant: keep it clear and courteous.',
                'success' => 'Request rejected.',
            ],
            'suspend' => [
                'label' => 'Suspend account',
                'modal_heading' => 'Suspend the account of :name',
                'modal_description' => 'The member can no longer sign in until the account is reactivated.',
                'submit' => 'Suspend account',
                'reason' => 'Reason for suspension',
                'reason_help' => 'The reason is stored on the account and in the activity log.',
                'success' => 'Account suspended.',
                'bulk_label' => 'Suspend selected',
                'bulk_modal_heading' => 'Suspend the selected accounts',
                'bulk_modal_description' => 'The selected active accounts are suspended, except your own.',
                'bulk_success' => 'Selected accounts suspended.',
                'bulk_partial' => ':success of :total suspended. The others are not active or are your own account.',
                'bulk_none' => 'No account suspended: none of the selected accounts can be suspended.',
            ],
            'reactivate' => [
                'label' => 'Reactivate',
                'modal_heading' => 'Reactivate the account of :name',
                'modal_description' => 'The member will be able to sign in again.',
                'modal_description_rejected' => 'The request is approved after all: the account becomes active and its owner is notified on the platform and by email.',
                'submit' => 'Reactivate',
                'note' => 'Note',
                'note_help' => 'Optional, kept in the activity log only.',
                'success' => 'Account reactivated.',
            ],
            'impersonate' => [
                'label' => 'Sign in as this member',
            ],
            'send_reset_link' => [
                'label' => 'Send a password link',
                'modal_heading' => 'Send a link to set the password',
                'modal_description' => 'A time-limited link to choose a new password will be sent to :email.',
                'submit' => 'Send link',
                'success' => 'Link sent.',
                'success_body' => 'The link was sent to :email.',
                'failure' => 'The link could not be sent',
            ],
        ],

        'notifications' => [
            'created' => 'Account created.',
            'created_with_link' => 'Account created. The member received a link to choose their password.',
        ],

        'empty_state' => [
            'heading' => 'No members',
            'description' => 'No member matches this search or these filters.',
        ],

        'validation' => [
            'name_ar_script' => 'Write the full name in Arabic script.',
            'name_latin_script' => 'Write the full name in Latin script.',
        ],
    ],

    'faculties' => [
        'sections' => [
            'details' => 'Faculty details',
            'translations' => 'Name and description',
        ],
        'fields' => [
            'code_help' => 'Short code, unique within the institution, for example FSECG.',
            'institution_locked' => 'A faculty that has departments or members cannot change institution.',
            'is_active_help' => 'Inactive faculties are not offered at registration.',
            'departments_count' => 'Departments',
        ],
        'delete_blocked' => 'A faculty that still has departments or members cannot be deleted.',
        'empty_state' => [
            'heading' => 'No faculties',
            'description' => 'Add the faculties members will choose from when they register.',
        ],
    ],

    'departments' => [
        'sections' => [
            'details' => 'Department details',
            'translations' => 'Department name',
        ],
        'fields' => [
            'faculty_locked' => 'A department that has members cannot change faculty.',
        ],
        'delete_blocked' => 'A department that still has members cannot be deleted.',
        'empty_state' => [
            'heading' => 'No departments',
            'description' => 'Add the departments members will choose from when they register.',
        ],
    ],

    'causes' => [
        'sections' => [
            'details' => 'Cause details',
            'translations' => 'Name and description',
        ],
        'fields' => [
            'sdg_number_help' => 'From 1 to 17 for the Sustainable Development Goals; leave empty for a local cause.',
            'icon_help' => 'The icon is shown next to the cause name.',
            'is_active_help' => 'Inactive causes are not offered to members.',
            'sdg' => 'SDG',
            'sdg_badge' => 'SDG :number',
            'local_cause' => 'Local cause',
            'shared' => 'Shared by all institutions',
            'institution_help' => 'Leave empty to share the cause with every institution.',
        ],
        'validation' => [
            'sdg_shared' => 'Sustainable Development Goals are shared by every institution: leave the institution empty.',
            'foreign_members' => 'Members of other institutions chose this cause, so it cannot become a cause of this institution. Create a new local cause instead.',
        ],
        'filters' => [
            'type' => 'Type of cause',
            'sdg_only' => 'Sustainable Development Goals',
            'local_only' => 'Local causes',
            'scope' => 'Availability',
            'shared_only' => 'Shared causes',
            'institution_only' => 'Causes of one institution',
        ],
        'empty_state' => [
            'heading' => 'No causes',
            'description' => 'Add the causes members pick their interests from.',
        ],
    ],

    'roles' => [
        'navigation_label' => 'Roles and permissions',
    ],

    'activities' => [
        'events' => [
            'other' => 'Event',
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'suspended' => 'Suspended',
            'reactivated' => 'Reactivated',
            'access_updated' => 'Access updated',
            'impersonation_started' => 'Signed in as member',
            'impersonation_ended' => 'Left member session',
            'permissions_granted' => 'Permissions granted',
            'permissions_revoked' => 'Permissions revoked',
            'invitation_sent' => 'Invitation sent',
            'invitation_accepted' => 'Invitation accepted',
            'withdrawn' => 'Withdrawn',
            'contact_anonymised' => 'Contact details anonymised',
            'expired' => 'Expired',
            'graduated' => 'Graduated',
            'graduation_reverted' => 'Graduation reverted',
            'institution_changed' => 'Institution changed',
            'archived' => 'Archived',
            'consent_withdrawn' => 'Consent withdrawn',
            'reordered' => 'Reordered',
            'exported' => 'Exported',
            'hidden' => 'Hidden',
            'unhidden' => 'Unhidden',
            'auto_hidden' => 'Hidden automatically after reports',
            'removed' => 'Removed by moderation',
            'reports_dismissed' => 'Reports dismissed',
            'reports_actioned' => 'Reports actioned',
            'hours_approved' => 'Volunteer hours approved',
            'hours_rejected' => 'Volunteer hours rejected',
            'member_banned' => 'Member banned',
            'member_unbanned' => 'Member unbanned',
            'member_muted' => 'Member muted',
            'role_changed' => 'Role changed',
            'ownership_transferred' => 'Space ownership transferred',
        ],
        'fields' => [
            'date' => 'Date',
            'causer' => 'By',
            'event' => 'Event',
            'subject' => 'Record',
            'subject_type' => 'Record type',
            'changes' => 'Changed fields',
            'log_name' => 'Log',
            'reason' => 'Reason',
        ],
        'filters' => [
            'from' => 'From',
            'until' => 'Until',
            'from_indicator' => 'Since :date',
            'until_indicator' => 'Until :date',
        ],
        'changes' => [
            'heading' => 'Changes',
            'caption' => 'Previous and new values of each field',
            'attribute' => 'Field',
            'old' => 'Before',
            'new' => 'After',
            'none' => 'No changes were recorded for this event.',
            'empty_value' => 'Empty',
        ],
        'deleted_subject' => 'Deleted record',
        'deleted_causer' => 'Deleted member',
        'system' => 'System',
        'applicant' => 'Applicant',
        'empty_state' => [
            'heading' => 'The log is empty',
            'description' => 'Records created, updated and deleted, and decisions on accounts, will appear here.',
        ],
    ],

    'widgets' => [
        'members_overview' => [
            'heading' => 'Members',
            'description' => 'The small charts show the trend over the last twelve months.',
            'members' => 'Active members',
            'members_description' => 'Registered accounts in total: :count',
            'students' => 'Students',
            'teachers' => 'Teachers',
            'staff' => 'Staff',
            'active_members_description' => 'Active accounts',
            'alumni' => 'Alumni',
            'alumni_description' => 'Graduates with an active account',
            'pending' => 'Awaiting approval',
            'pending_description' => 'Waiting for your decision',
            'pending_none' => 'No pending requests',
            'new_this_month' => 'Registrations this month',
            'new_this_month_description' => 'Since the start of the month',
        ],
        'members_by_faculty' => [
            'heading' => 'Members by faculty',
            'description' => 'Active members of each faculty, by member type.',
            'empty' => 'No active members in the faculties yet',
        ],
        'registrations' => [
            'heading' => 'Registrations over time',
            'description' => 'New accounts per month.',
            'period' => 'Last :months months',
            'total' => 'All registrations',
            'month' => 'Month',
        ],
        'pending_approvals' => [
            'heading' => 'Requests awaiting approval',
            'description' => 'Oldest first. Approve or reject them right here.',
            'waiting_since' => 'Waiting since',
            'open' => 'Open member page',
            'empty_heading' => 'No pending requests',
            'empty_description' => 'Every membership request has been handled.',
        ],
        'welcome' => [
            'heading' => 'Welcome, :name',
            'intro' => 'This is your space in the platform’s admin panel.',
            'media_cell_intro' => 'As a member of the media and communication cell, you will manage the cell’s content on the platform from here.',
            'coming_heading' => 'Coming soon',
            'coming_news' => 'Publishing news and articles in three languages.',
            'coming_albums' => 'Photo albums of events and initiatives.',
            'coming_newsletter' => 'Preparing the monthly newsletter.',
            'account_hint' => 'Until then, keep your profile up to date and turn on two-factor authentication to protect your account.',
            'profile' => 'My profile',
            'security' => 'Security',
        ],
    ],

    'exports' => [
        'completed_title' => 'Export completed',
        'completed_body' => 'Your :label export is complete. Rows exported: :count.',
        'failed_rows' => 'Rows that could not be exported: :count.',
        'translated_column' => ':column (:language)',
        'columns' => [
            'uuid' => 'Public identifier',
            'subject_uuid' => 'Public identifier of the record',
        ],
        'records' => [
            'users' => 'members',
            'faculties' => 'faculties',
            'departments' => 'departments',
            'causes' => 'causes',
            'activities' => 'activity log',
        ],
    ],

    'notifications' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        'account_approved' => [
            'subject' => 'Your :app account has been approved',
            'title' => 'Your account has been approved',
            'body' => 'You can now use every section of your space.',
            'line' => 'We are pleased to let you know that the programme team has approved your account on the platform.',
            'action' => 'Go to my space',
            'outro' => 'We wish you a rewarding experience serving the community.',
        ],
        'account_rejected' => [
            'subject' => 'Your request to join :app',
            'title' => 'Your request was not accepted',
            'body' => 'The programme team could not accept your request to join the platform.',
            'line' => 'We regret to inform you that the programme team could not accept your request to join the platform.',
            'reason' => 'Reason: :reason',
            'outro' => 'If you have questions or further information, please get in touch with the programme team.',
        ],
    ],

    'impersonation' => [
        'banner' => 'You are browsing the platform as',
        'leave' => 'Back to my account',
    ],

];
