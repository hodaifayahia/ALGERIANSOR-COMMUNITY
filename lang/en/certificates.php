<?php

/*
| Certificates and their public verification (Phase 8 contract §8, ADR P8-K). Owner: p8-talents.
*/

return [

    'placeholder' => [
        'heading' => 'Certificates are being prepared',
        'description' => 'This page will be available soon.',
    ],

    'titles' => [
        'event_attendance' => 'Certificate of attendance: :subject',
        'volunteer_hours' => 'Volunteering certificate: :subject',
        'project_accepted' => 'Project certificate: :subject',
        'manual' => 'Certificate of recognition',
    ],

    'mine' => [
        'empty' => 'You have no certificates yet',
        'empty_help' => 'Certificates are issued after attending events, getting volunteer hours approved and having projects accepted.',
        'issued_on' => 'Issued on :date',
        'print' => 'Print',
        'copy_link' => 'Copy the verification link',
        'copied' => 'Link copied',
    ],

    'print' => [
        'language' => 'Certificate language',
        'print' => 'Print',
        'heading' => 'Certificate',
        'awarded_to' => 'This certificate is awarded to',
        'sentences' => [
            'event_attendance' => 'in recognition of their attendance and active participation.',
            'volunteer_hours' => 'in recognition of their volunteering in the service of the community.',
            'project_accepted' => 'in recognition of their contribution to a project with social impact.',
            'manual' => 'in recognition of their efforts and contribution to social responsibility.',
        ],
        'hours' => 'Volunteer hours: :hours',
        'issued_on' => 'Issued on :date',
        'verify_hint' => 'To verify this certificate, scan the code or visit the link:',
        'qr_label' => 'Certificate verification QR code',
        'revoked' => 'Revoked certificate',
    ],

    'verify' => [
        'title' => 'Verify a certificate',
        'intro' => 'Enter the code printed on the certificate to check that it is genuine.',
        'code_label' => 'Certificate code',
        'submit' => 'Verify',
        'holder' => 'Holder',
        'certificate_title' => 'Certificate title',
        'statuses' => [
            'valid' => 'This certificate is valid.',
            'revoked' => 'This certificate has been revoked.',
            'not_found' => 'No certificate matches this code.',
        ],
    ],

    'admin' => [
        'sections' => [
            'details' => 'Certificate details',
            'verification' => 'Verification',
        ],
        'columns' => [
            'holder' => 'Holder',
            'issued_at' => 'Issued on',
            'issued_by' => 'Issued by',
            'hours' => 'Volunteer hours',
            'revoked_at' => 'Revoked on',
            'verify_url' => 'Verification link',
        ],
        'fields' => [
            'event_id' => 'Event',
            'initiative_id' => 'Initiative',
            'project_id' => 'Project',
            'holder' => 'Member',
            'title' => 'Certificate title',
            'reason' => 'Reason for revocation',
        ],
        'actions' => [
            'issueForEvent' => 'Event certificates',
            'issueForEvent_help' => 'Issues a certificate of attendance to every checked-in attendee, never twice to the same person.',
            'issueForInitiative' => 'Initiative certificates',
            'issueForInitiative_help' => 'Issues a volunteering certificate to every volunteer with approved hours, with their total.',
            'issueForProject' => 'Project certificates',
            'issueForProject_help' => 'Issues a certificate to every team member of an accepted project.',
            'issueManual' => 'Certificate for a member',
            'revoke' => 'Revoke',
            'revoke_heading' => 'Revoke the certificate',
            'revoke_description' => 'The certificate stays verifiable and shows as “revoked”; the reason is never shown publicly.',
            'print' => 'Print',
            'verify' => 'Verification page',
        ],
        'notifications' => [
            'issued' => '{0} No new certificate issued.|{1} One certificate issued.|[2,*] :count certificates issued.',
            'issued_one' => 'The certificate has been issued.',
            'revoked' => 'The certificate has been revoked.',
        ],
    ],

    'notifications' => [
        'issued' => [
            'title' => 'A new certificate was issued to you',
            'action' => 'View my certificates',
        ],
    ],

    'errors' => [
        'not_eligible' => 'This member does not meet the conditions for this certificate.',
        'already_revoked' => 'This certificate is already revoked.',
        'reason_required' => 'The reason for revocation is required.',
        'title_required' => 'The Arabic title of the certificate is required.',
        'other_institution' => 'You cannot issue certificates for another institution’s activity.',
        'project_not_showcased' => 'Certificates are only issued for an accepted project.',
    ],

];
