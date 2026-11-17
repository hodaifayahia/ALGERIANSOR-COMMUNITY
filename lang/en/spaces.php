<?php

return [

    /*
    | Community — spaces and clubs (Phase 4). Owner: p4-spaces.
    */

    'heading' => 'Spaces and clubs',

    'directory' => [
        'subheading' => 'Join the spaces of your institution, take part in the clubs and answer your invitations.',
        'tabs_label' => 'Spaces lists',
        'search_label' => 'Search spaces by name',
        'search_placeholder' => 'Search by name…',
        'load_more' => 'Show more spaces',
        'empty' => [
            'mine' => [
                'heading' => 'You have not joined a space yet',
                'description' => 'Discover the spaces of your institution and join the ones that interest you.',
                'action' => 'Discover spaces',
            ],
            'discover' => [
                'heading' => 'No new space to discover',
                'description' => 'You have already joined every open space. New spaces will appear here.',
            ],
            'clubs' => [
                'heading' => 'No club yet',
                'description' => 'The clubs of your institution will appear here as soon as the administration creates them.',
            ],
            'invitations' => [
                'heading' => 'No pending invitation',
                'description' => 'When someone invites you to a space, the invitation will appear here.',
            ],
            'search' => [
                'heading' => 'No space matches your search',
                'description' => 'Check the spelling or try another word.',
            ],
        ],
    ],

    'tabs' => [
        'mine' => 'My spaces',
        'discover' => 'Discover',
        'clubs' => 'Clubs',
        'invitations' => 'Invitations',
    ],

    'states' => [
        'owner' => 'Space owner',
        'moderator' => 'Coordinator',
        'member' => 'Member',
        'pending' => 'Request pending',
        'invited' => 'Invited',
        'muted_until' => 'Participation paused until :date',
    ],

    'actions' => [
        'create' => 'Create a space',
        'create_heading' => 'Create a space',
        'create_description' => 'You will be its owner: you can then invite your students and appoint coordinators.',
        'create_submit' => 'Create the space',
        'edit' => 'Edit the space',
        'edit_heading' => 'Edit the space',
        'delete' => 'Delete the space',
        'open' => 'Open',
        'join' => 'Join',
        'request' => 'Ask to join',
        'cancel_request' => 'Withdraw my request',
        'accept' => 'Accept the invitation',
        'decline' => 'Decline',
        'leave' => 'Leave the space',
        'invite' => 'Invite members',
    ],

    'member_actions' => [
        'approve' => 'Approve',
        'reject' => 'Reject',
        'changeRole' => 'Role',
        'assignOffice' => 'Office',
        'mute' => 'Pause',
        'unmute' => 'Resume participation',
        'ban' => 'Ban',
        'unban' => 'Lift the ban',
        'remove' => 'Remove',
        'withdrawInvitation' => 'Withdraw the invitation',
    ],

    'modals' => [
        'leave' => [
            'heading' => 'Leave this space?',
            'description' => 'You will no longer be able to post here. You can join again later, depending on the space access.',
        ],
        'delete' => [
            'heading' => 'Delete this space?',
            'description' => 'The space and its posts will no longer be visible to members. The administration can restore it if needed.',
        ],
        'invite' => [
            'heading' => 'Invite members',
            'description' => 'Choose teachers or students of your institution. They will receive an invitation they can accept or decline.',
            'field' => 'Members to invite',
            'submit' => 'Send the invitations',
        ],
        'reject' => [
            'heading' => 'Reject this request?',
        ],
        'role' => [
            'field' => 'Role in the space',
        ],
        'office' => [
            'description' => 'An office is a title in the club; each office has a single holder.',
            'field' => 'Club office',
            'none' => 'No office',
        ],
        'mute' => [
            'description' => 'The member can still read but cannot post or comment during this period.',
            'field' => 'Duration',
        ],
        'ban' => [
            'heading' => 'Ban this member?',
            'description' => 'The member will no longer see the space or take part in it until the ban is lifted.',
        ],
        'unban' => [
            'heading' => 'Lift the ban?',
            'description' => 'The member will see the space again and can join it according to its access.',
        ],
        'remove' => [
            'heading' => 'Remove this member?',
            'description' => 'The member leaves the space; their posts stay.',
        ],
    ],

    'toasts' => [
        'created' => 'Your space has been created',
        'updated' => 'The space has been updated',
        'deleted' => 'The space has been deleted',
        'joined' => 'Welcome to “:space”',
        'requested' => 'Your request to join “:space” has been sent',
        'request_cancelled' => 'Your request has been withdrawn',
        'accepted' => 'Welcome to “:space”',
        'declined' => 'The invitation has been declined',
        'left' => 'You have left “:space”',
        'invited' => 'Invitations sent. Number of invitations: :count',
        'invited_none' => 'No invitation sent: the chosen members are already in the space or cannot join it.',
        'approved' => 'The request has been approved',
        'rejected' => 'The request has been rejected',
        'role_changed' => 'The role has been updated',
        'office_assigned' => 'The office has been updated',
        'muted' => 'Participation paused',
        'unmuted' => 'Participation resumed',
        'banned' => 'The member has been banned from the space',
        'unbanned' => 'The ban has been lifted',
        'removed' => 'The member has been removed from the space',
        'invitation_withdrawn' => 'The invitation has been withdrawn',
    ],

    'errors' => [
        'owner_not_participant' => 'The owner must be a teacher or a student taking part in the community of this institution.',
        'name_required' => 'Enter the name of the space.',
        'not_participant' => 'This person cannot take part in this space.',
        'administrators_only' => 'Only the administration can transfer the ownership of a space.',
        'owner_role' => 'The owner role changes only through an ownership transfer by the administration.',
        'not_club' => 'Offices exist only in clubs.',
        'not_pending' => 'This request has already been handled.',
        'not_active' => 'This person is not an active member of the space.',
        'self' => 'You cannot do this on your own membership.',
        'protected_member' => 'Only the owner or the administration can do this for a coordinator or the owner.',
        'already_member' => 'This person is already a member of the space.',
        'banned_member' => 'This person is banned from the space; lift the ban first.',
    ],

    'form' => [
        'name' => 'Space name',
        'access' => 'Who can join',
        'description' => 'Description',
        'rules' => 'Space rules',
        'rules_help' => 'Optional: a few simple rules members agree to respect.',
        'cover' => 'Cover image',
        'cover_help' => 'JPEG, PNG or WebP. Maximum size in MB: :size.',
    ],

    'page' => [
        'tabs_label' => 'Space sections',
        'tabs' => [
            'posts' => 'Posts',
            'about' => 'About',
            'members' => 'Members',
        ],
        'type_filter' => 'Post type',
        'all_types' => 'All posts',
        'invited_notice' => 'You have been invited to this space: accept the invitation to read and share posts.',
        'locked' => [
            'heading' => 'Posts are for members',
            'request' => 'Ask to join this space; once your request is approved, you can read and share posts.',
            'invite' => 'This space is for its members only.',
        ],
    ],

    'about' => [
        'description' => 'About the space',
        'no_description' => 'No description yet.',
        'rules' => 'Space rules',
        'no_rules' => 'No particular rules: the community charter applies.',
        'team' => 'The team',
        'owner' => 'Owner',
        'no_owner' => 'Not assigned',
        'moderators' => 'Coordinators',
        'no_moderators' => 'No coordinator yet',
        'officers' => 'Club officers',
        'no_officers' => 'No office assigned yet',
        'access' => 'Access',
        'created' => 'Created on',
        'separator' => ', ',
    ],

    'members' => [
        'sections' => [
            'active' => 'Members: :count',
            'pending' => 'Join requests: :count',
            'invited' => 'Pending invitations: :count',
            'banned' => 'Banned members: :count',
        ],
        'since' => [
            'pending' => 'Requested on :date',
            'invited' => 'Invited on :date',
            'banned' => 'Banned on :date',
        ],
        'empty' => 'No member yet.',
        'more' => 'Other members not shown: :count',
        'load_more' => 'Show more members',
    ],

    'notifications' => [
        'requested' => [
            'title' => ':name asks to join a space',
            'body' => 'A new join request is waiting in the “:space” space.',
            'action' => 'Review the requests',
        ],
        'approved' => [
            'title' => 'Welcome to “:space”',
            'body' => 'Your join request has been approved: you can now read and share posts.',
            'action' => 'Open the space',
        ],
        'invited' => [
            'title' => ':name invites you to join “:space”',
            'body' => 'Accept the invitation to take part in the space, or decline it.',
            'action' => 'See the invitation',
        ],
    ],

];
