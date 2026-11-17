<?php

/*
| Agreements registry (Phase 8): admin resource, partner page, company-profile link.
*/

return [

    'sections' => [
        'details' => 'Agreement details',
        'texts' => 'Title and objectives',
        'parties' => 'Parties, commitments and signatories',
        'document' => 'Signed copy',
        'internal' => 'Internal use',
    ],

    'fields' => [
        'title' => 'Agreement title',
        'organization' => 'Partner organisation',
        'institution' => 'Linked institution',
        'type' => 'Agreement type',
        'status' => 'Status',
        'reference' => 'Reference',
        'signed_at' => 'Signing date',
        'start_date' => 'Start date',
        'end_date' => 'End date',
        'objectives' => 'Objectives',
        'parties' => 'Parties',
        'party_name' => 'Party name',
        'represented_by' => 'Represented by',
        'commitments' => 'Commitments',
        'party' => 'Party',
        'commitment_text' => 'Commitment',
        'progress' => 'Progress',
        'signatories' => 'Signatories',
        'signatory_name' => 'Signatory name',
        'signatory_title' => 'Signatory title',
        'responsible_persons' => 'People in charge of follow-up',
        'document' => 'Signed agreement (PDF)',
        'is_primary' => 'ASR agreement',
    ],

    'helpers' => [
        'institution' => 'Optional: lets the administrators of this institution view the agreement.',
        'signing' => 'The signing date, the start date and at least one signatory are required once the agreement is signed or active.',
        'responsible_persons' => 'Administrators only, never shown to partners or the public.',
        'document' => 'One PDF file, :size MB at most. Kept in private storage, never published.',
    ],

    'parties' => [
        'university' => 'University of Ghardaïa',
        'algeriansor' => 'ALGERIANSOR COMMUNITY',
    ],

    'filters' => [
        'expired' => 'Expired',
    ],

    'actions' => [
        'mark_primary' => 'Set as ASR agreement',
        'mark_primary_confirm' => 'This agreement will be shown on the public pages as the agreement of the Algerian Social Responsibility programme, replacing the current one.',
        'mark_primary_done' => 'The agreement is now the ASR agreement.',
        'download' => 'Download the signed copy',
        'view' => 'Details',
    ],

    'no_document' => 'The signed copy has not been uploaded yet.',

    'empty' => [
        'heading' => 'No agreements',
        'description' => 'Add the first partnership agreement to the registry.',
    ],

    'partner' => [
        'subheading' => 'The agreements concluded with your organisation, with their signed copy when available.',
        'empty' => [
            'heading' => 'No agreements yet',
            'description' => 'The agreements concluded with your organisation will appear here once they are recorded.',
        ],
    ],

    'company_profile' => [
        'heading' => 'The ASR agreement is in the agreements registry',
        'text' => 'The cooperation agreement shown on the public site is edited in the agreements registry: it is the agreement set as the “ASR agreement”.',
        'action' => 'Open the agreements registry',
    ],

    'section_note' => 'The agreement summary comes from the ASR agreement of the registry (Partnerships → Agreements). An optional link can be added below it.',

    'errors' => [
        'not_allowed' => 'You cannot perform this action.',
        'trashed' => 'A deleted agreement cannot become the ASR agreement.',
    ],

];
