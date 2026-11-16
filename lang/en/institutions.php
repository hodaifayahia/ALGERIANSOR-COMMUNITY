<?php

/*
| Institutions (Phase 2 contract §7.1): the admin resource, the institution switcher of national
| administrators and the per-institution overview widget. Field labels shared with other screens live in
| models.attributes.
*/

return [

    'sections' => [
        'identity' => 'Identification and visibility',
        'translations' => 'Name and city',
        'presentation' => 'Website and logo',
        'registration' => 'Registration rules',
    ],

    'fields' => [
        'name' => 'Name',
        'translations_help' => 'Arabic is required. French and English are optional; the Arabic text is shown wherever a translation is missing.',
        'national_only' => 'Only national administrators can change these settings.',
        'code_help' => 'A short unique code in capital letters, such as UGHARDAIA.',
        'sort_order_help' => 'Position of the institution in the lists.',
        'is_active_help' => 'An inactive institution accepts no new registrations and is hidden from public lists. Its members can still sign in.',
        'website_help' => 'Full address, starting with https://.',
        'logo_help' => 'JPEG, PNG or WebP image of at most :size MB. Until a logo is added, the name is shown instead.',
        'no_logo' => 'No logo yet: the name is shown instead.',
        'email_domains_help' => 'Domains of the institution’s e-mail addresses, without @ (for example univ-ghardaia.dz). A domain belongs to one institution only. Press Enter after each domain.',
        'email_domains_placeholder' => 'Add a domain',
        'restrict_email_domains_help' => 'When enabled, only addresses on the domains above can register with this institution.',
        'registration_open_help' => 'When disabled, nobody can register with this institution.',
        'teachers_require_approval_help' => 'New teacher accounts wait for an administrator’s approval before they can sign in.',
        'staff_require_approval_help' => 'New staff accounts wait for an administrator’s approval before they can sign in.',
        'primary' => 'Primary institution',
        'not_set' => 'Not set',
    ],

    'validation' => [
        'code_format' => 'The code may contain only Latin letters, digits, hyphens and underscores.',
        'code_taken' => 'Another institution already uses this code.',
        'email_domain_format' => '“:domain” is not a valid domain. Enter a bare domain such as univ-ghardaia.dz, without @, spaces or wildcards.',
        'email_domain_taken' => 'The domain :domain already belongs to :institution.',
        'email_domains_required' => 'Add at least one domain, or turn off the domain restriction.',
    ],

    'table' => [
        'logo_alt' => 'Logo of :name',
    ],

    'delete' => [
        'primary' => 'The primary institution cannot be deleted.',
        'dependents' => 'An institution that still has faculties, members or local causes cannot be deleted.',
    ],

    'empty_state' => [
        'heading' => 'No institutions',
        'description' => 'Add the universities whose members use the platform.',
    ],

    'switcher' => [
        'label' => 'Institution shown',
        'all' => 'All institutions',
        'apply' => 'Show this institution',
        'inactive' => ':name (inactive)',
        'switched' => 'You are now viewing :institution.',
        'switched_all' => 'You are now viewing all institutions.',
        'invalid' => 'This institution could not be found.',
    ],

    'overview' => [
        'heading' => 'Institutions at a glance',
        'description' => 'Active members by member type, faculties and accounts awaiting approval in each institution.',
        'columns' => [
            'institution' => 'Institution',
            'students' => 'Students',
            'teachers' => 'Teachers',
            'staff' => 'Staff',
            'alumni' => 'Alumni',
            'members' => 'Active members',
            'faculties' => 'Faculties',
            'pending' => 'Awaiting approval',
        ],
        'totals' => 'All institutions',
        'inactive' => 'Inactive',
        'open' => 'Open the page of :institution',
        'empty' => 'No institution has been added yet.',
    ],

];
