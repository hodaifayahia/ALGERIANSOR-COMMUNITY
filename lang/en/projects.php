<?php

return [

    /*
    | SRFP projects (Phase 7). Owner: p7-srfp.
    */

    'criteria_help' => [
        'relevance' => 'How well the project answers a real need of the target community and the social responsibility goals.',
        'feasibility' => 'How realistic the budget, duration and resources are, and whether the team can deliver.',
        'impact' => 'The expected impact on the target community and whether it can be measured.',
        'innovation' => 'How new the idea or the approach is compared with existing solutions.',
        'sustainability' => 'Whether the project can continue once the support ends.',
    ],

    'errors' => [
        'invalid_scores' => 'Give every criterion a score from 1 to 5.',
        'recommendation_required' => 'Choose your recommendation before submitting the review.',
        'review_submitted' => 'This review was submitted and can no longer be changed.',
        'no_reviewer' => 'Choose at least one reviewer.',
        'invalid_reviewer' => 'The reviewer must be an active teacher of the project’s institution.',
        'invalid_transition' => 'The project’s status cannot be changed this way right now.',
        'note_required' => 'Write the reason for the decision; the team will read it.',
        'review_required' => 'At least one submitted review is needed before accepting or rejecting.',
        'invalid_member' => 'Only active students of your institution can be added.',
        'already_member' => 'This student is already in the team.',
        'team_full' => 'The team is full: :max members at most, lead included.',
        'lead_stays' => 'The team lead cannot be removed from the project.',
        'not_member' => 'This person is not in the team.',
        'required_to_submit' => 'Fill in “:field” before submitting.',
        'cause_required' => 'Choose at least one cause before submitting.',
        'invalid_cause' => 'One of the chosen causes is not available.',
        'not_editable' => 'The project cannot be edited in its current status.',
        'voting_window' => 'Voting must end in the future and within :days days.',
        'voting_not_open' => 'Voting is not open for this project.',
        'cannot_vote' => 'You cannot vote for this project.',
        'too_many_votes' => 'Too many attempts in a short time; try again in a minute.',
    ],

    'empty' => [
        'heading' => 'No projects yet',
        'description' => 'Propose a social project with your classmates: start with a draft, complete it, then submit it to the programme committee.',
    ],

    'card' => [
        'team_size' => 'Team members: :count',
        'updated' => 'Updated on :date',
    ],

    'sections' => [
        'details' => 'Project sheet',
    ],

    'fields' => [
        'causes_help' => 'The causes and sustainable development goals the project serves.',
        'problem_help' => 'Describe the problem as the people concerned experience it, with figures if you have them.',
        'attachments_help' => 'Up to :count files of :size MB each. Only the team, the reviewers and the committee can see them.',
        'student' => 'Student',
        'student_help' => 'Search by name among the students of your institution. Teams have at most :max members.',
        'decision_note_help' => 'The project team will read this text.',
        'reviewers' => 'Reviewers',
        'reviewers_help' => 'Teachers of the institution taking part in the programme.',
    ],

    'consent' => [
        'heading' => 'Showing on the public site',
        'description' => 'Once accepted, the project appears on the public projects page with only its title, summary, field, causes and team size, without any name. You can withdraw your consent at any time.',
        'checkbox' => 'As team lead, I agree to show the project on the public site.',
    ],

    'actions' => [
        'create' => 'New project',
        'create_description' => 'Start with the title, summary and field, then complete the details in the project workspace.',
        'save' => 'Save',
        'submit' => 'Submit to the committee',
        'resubmit' => 'Resubmit',
        'submit_description' => 'The project cannot be edited once submitted, unless the committee requests changes.',
        'withdraw' => 'Withdraw submission',
        'withdraw_description' => 'The project goes back to an editable draft.',
        'start' => 'Start delivery',
        'complete' => 'Mark as completed',
        'make_public' => 'Show on the public site',
        'make_private' => 'Stop showing publicly',
        'leave' => 'Leave the team',
        'leave_description' => 'You will no longer be part of this project.',
        'delete' => 'Delete the project',
        'delete_description' => 'The project and everything attached to it will be deleted.',
        'add_member' => 'Add a member',
        'remove_member' => 'Remove from the team',
        'remove_member_description' => 'This member will be removed from the project team.',
        'requestChanges' => 'Request changes',
        'accept' => 'Accept the project',
        'reject' => 'Reject the project',
        'decision_description' => 'The team is told about the decision and the written note.',
        'assign_reviewers' => 'Assign reviewers',
        'unassign' => 'Unassign',
        'open_voting' => 'Open voting',
        'open_voting_description' => 'Voting starts now and ends on the chosen date (:days days at most).',
        'close_voting' => 'Close voting',
    ],

    'toasts' => [
        'created' => 'The project draft was created.',
        'saved' => 'Changes saved.',
        'submitted' => 'The project was submitted to the committee.',
        'withdrawn' => 'Submission withdrawn: the project is a draft again.',
        'started' => 'Project delivery has started.',
        'completed' => 'The project is marked as completed.',
        'made_public' => 'The project will show on the public site once accepted.',
        'made_private' => 'The project is no longer shown on the public site.',
        'left' => 'You left the project team.',
        'deleted' => 'The project was deleted.',
        'member_added' => 'The member was added to the team.',
        'member_removed' => 'The member was removed from the team.',
        'voted' => 'Your vote was recorded.',
        'vote_withdrawn' => 'Your vote was withdrawn.',
        'review_saved' => 'Draft saved.',
        'review_submitted' => 'The review was submitted to the committee.',
        'decided' => 'Decision recorded and sent to the team.',
        'reviewers_assigned' => 'The project was assigned to the reviewers.',
        'reviewer_unassigned' => 'The assignment was removed.',
        'voting_opened' => 'Voting is open.',
        'voting_closed' => 'Voting is closed.',
    ],

    'workspace' => [
        'progress' => 'Project steps',
        'decision' => 'Committee decision: :status',
        'reviews' => 'Reviewers’ opinions',
        'reviewer_n' => 'Reviewer :n',
        'former_member' => 'Former member',
        'status' => 'Tracking',
        'public_page' => 'Public site',
        'public_yes' => 'Showing accepted',
        'public_no' => 'Not shown',
        'no_attachments' => 'No attachments.',
    ],

    'voting' => [
        'tabs' => [
            'open' => 'Open voting',
            'results' => 'Results',
        ],
        'vote' => 'I support it',
        'withdraw' => 'Withdraw my vote',
        'own_project' => 'Your team’s project',
        'days_left' => 'Days left: :count',
        'count' => 'Votes: :count',
        'hidden_until' => 'The result shows once voting closes (:date).',
        'closed_on' => 'Closed on :date',
        'empty_open' => 'No voting is open right now.',
        'empty_results' => 'No results in the last three months.',
    ],

    'reviews' => [
        'empty' => [
            'heading' => 'No reviews assigned to you',
            'description' => 'Projects the programme committee assigns to you show here.',
        ],
        'assigned_on' => 'Assigned on :date',
        'pending' => 'To review',
        'submitted' => 'Submitted',
    ],

    'review' => [
        'rubric' => 'Review rubric',
        'rubric_help' => 'Give every criterion a score from 1 (weak) to 5 (excellent). The total uses the criteria weights.',
        'opinion' => 'Your opinion',
        'public_comment_help' => 'Shown to the team without your name.',
        'private_comment_help' => 'Only the committee can read it.',
        'save_draft' => 'Save draft',
        'submit' => 'Submit review',
        'submit_description' => 'You cannot change the review once submitted, unless the team resubmits the project.',
        'already_submitted' => 'You submitted this review on :date.',
        'closed' => 'Review closed: the project is not under review.',
        'total' => 'Total: :total out of 100',
        'total_pending' => 'The total shows once every criterion is scored.',
    ],

    'admin' => [
        'columns' => [
            'reviews' => 'Reviews',
            'reviews_state' => ':submitted of :assigned',
            'average' => 'Average',
        ],
        'sections' => [
            'decision' => 'Decision and voting',
            'history' => 'Status history',
        ],
        'history_line' => ':date: from “:from” to “:to” (:by)',
        'more_actions' => 'More actions',
        'reviews_empty' => 'The project has not been assigned to any reviewer yet.',
    ],

    'notifications' => [
        'open' => 'Open',
        'member_added' => [
            'title' => 'You were added to a project team',
            'body' => ':name added you to the team of the project “:project”.',
        ],
        'submitted' => [
            'title' => 'New project to review',
            'body' => 'The project “:project” was submitted to the committee.',
        ],
        'status_changed' => [
            'title' => 'Project status: :status',
            'note' => 'Committee note: :note',
            'body' => [
                'draft' => 'The project “:project” is a draft again.',
                'submitted' => 'The project “:project” was submitted to the committee.',
                'under_review' => 'The project “:project” is now under review.',
                'needs_changes' => 'The committee requests changes to the project “:project”.',
                'accepted' => 'Congratulations, the project “:project” was accepted.',
                'in_progress' => 'Delivery of the project “:project” has started.',
                'completed' => 'The project “:project” is completed.',
                'rejected' => 'The project “:project” was not accepted.',
            ],
        ],
        'review_assigned' => [
            'title' => 'A project awaits your review',
            'body' => 'You were assigned to review the project “:project”.',
        ],
        'review_submitted' => [
            'title' => 'New review',
            'body' => 'A review was submitted for the project “:project”: :recommendation, total :total out of 100.',
        ],
    ],

];
