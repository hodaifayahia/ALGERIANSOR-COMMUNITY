<?php

return [

    'user' => [
        'singular' => 'User',
        'plural' => 'Users',
    ],

    'user_profile' => [
        'singular' => 'Profile',
        'plural' => 'Profiles',
    ],

    'faculty' => [
        'singular' => 'Faculty',
        'plural' => 'Faculties',
    ],

    'department' => [
        'singular' => 'Department',
        'plural' => 'Departments',
    ],

    'cause' => [
        'singular' => 'Cause',
        'plural' => 'Causes',
    ],

    'role' => [
        'singular' => 'Role',
        'plural' => 'Roles',
    ],

    'permission' => [
        'singular' => 'Permission',
        'plural' => 'Permissions',
    ],

    'activity' => [
        'singular' => 'Activity',
        'plural' => 'Activity log',
    ],

    'institution' => [
        'singular' => 'Institution',
        'plural' => 'Institutions',
    ],

    'organization' => [
        'singular' => 'Partner organisation',
        'plural' => 'Partner organisations',
    ],

    'partner_application' => [
        'singular' => 'Partner application',
        'plural' => 'Partner applications',
    ],

    'public_page' => [
        'singular' => 'Public page',
        'plural' => 'Public pages',
    ],

    'page_section' => [
        'singular' => 'Page section',
        'plural' => 'Page sections',
    ],

    'site_image' => [
        'singular' => 'Site image',
        'plural' => 'Site images',
    ],

    'faq_item' => [
        'singular' => 'FAQ question',
        'plural' => 'FAQ',
    ],

    'testimonial' => [
        'singular' => 'Testimonial',
        'plural' => 'Testimonials',
    ],

    'team_member' => [
        'singular' => 'Team member',
        'plural' => 'Team',
    ],

    'media_mention' => [
        'singular' => 'Media mention',
        'plural' => 'Media mentions',
    ],

    'app_release' => [
        'singular' => 'App release',
        'plural' => 'App releases',
    ],

    'contact_message' => [
        'singular' => 'Contact message',
        'plural' => 'Contact messages',
    ],

    'newsletter_subscriber' => [
        'singular' => 'Newsletter subscriber',
        'plural' => 'Newsletter subscribers',
    ],

    'conversion_event' => [
        'singular' => 'Conversion event',
        'plural' => 'Conversion events',
    ],

    'space' => [
        'singular' => 'Space',
        'plural' => 'Spaces and clubs',
    ],

    'space_member' => [
        'singular' => 'Space member',
        'plural' => 'Space members',
    ],

    'post' => [
        'singular' => 'Post',
        'plural' => 'Posts',
    ],

    'comment' => [
        'singular' => 'Comment',
        'plural' => 'Comments',
    ],

    'poll_option' => [
        'singular' => 'Poll option',
        'plural' => 'Poll options',
    ],

    'reaction' => [
        'singular' => 'Reaction',
        'plural' => 'Reactions',
    ],

    'content_report' => [
        'singular' => 'Report',
        'plural' => 'Reports',
    ],

    /*
    | Shared field labels of the Phase 1 models (forms, tables, validation messages).
    */
    'attributes' => [
        'name' => 'Full name (Latin script)',
        'name_ar' => 'Full name (Arabic script)',
        'display_name' => 'Name',
        'email' => 'Email address',
        'email_verified_at' => 'Email verified at',
        'password' => 'Password',
        'status' => 'Account status',
        'status_reason' => 'Reason for the status change',
        'status_changed_at' => 'Status changed at',
        'approved_at' => 'Approved at',
        'approved_by' => 'Approved by',
        'locale' => 'Interface language',
        'last_login_at' => 'Last sign-in',
        'onboarded_at' => 'Onboarding completed at',
        'privacy_consent_at' => 'Privacy policy accepted at',
        'terms_accepted_at' => 'Terms of use accepted at',
        'consent_version' => 'Consent version',
        'role' => 'Role',
        'roles' => 'Roles',
        'permissions' => 'Permissions',
        'avatar' => 'Profile photo',
        'member_type' => 'Member type',
        'level' => 'Study level',
        'student_id' => 'Student ID',
        'employee_id' => 'Employee ID',
        'faculty' => 'Faculty',
        'department' => 'Department',
        'phone' => 'Phone number',
        'bio' => 'Bio',
        'skills' => 'Skills',
        'visibility' => 'Profile visibility',
        'causes' => 'Causes',
        'code' => 'Code',
        'slug' => 'URL identifier',
        'short_name' => 'Short name',
        'description' => 'Description',
        'sort_order' => 'Order',
        'is_active' => 'Active',
        'sdg_number' => 'SDG number',
        'color' => 'Colour',
        'icon' => 'Icon',
        'members_count' => 'Members',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
        'deleted_at' => 'Deleted at',
        // Phase 2: institutions, partner organisations, partner applications and alumni.
        'institution' => 'Institution',
        'website' => 'Website',
        'city' => 'City',
        'logo' => 'Logo',
        'email_domains' => 'E-mail domains',
        'restrict_email_domains' => 'Registration limited to these domains',
        'registration_open' => 'Registrations open',
        'teachers_require_approval' => 'Teachers need approval',
        'staff_require_approval' => 'Staff members need approval',
        'users_count' => 'Members',
        'faculties_count' => 'Faculties',
        'type' => 'Type',
        'tier' => 'Partnership tier',
        'social_links' => 'Social media',
        'is_public' => 'Shown on the public site',
        'partnership_started_at' => 'Partnership start',
        'organization' => 'Partner organisation',
        'organization_name' => 'Organisation name',
        'organization_type' => 'Organisation type',
        'contact_name' => 'Contact person',
        'contact_name_ar' => 'Contact person (Arabic script)',
        'contact_role' => 'Contact person’s position',
        'contact_email' => 'Contact e-mail',
        'contact_phone' => 'Contact phone',
        'interests' => 'Intended contributions',
        'message' => 'Message',
        'reviewed_by' => 'Reviewed by',
        'reviewed_at' => 'Reviewed at',
        'decision_note' => 'Reason for the decision',
        'contact_anonymised_at' => 'Contact details anonymised at',
        'graduation_year' => 'Graduation year',
        'graduated_at' => 'Graduation recorded at',
        'graduated_by' => 'Graduation recorded by',
        // Phase 3: public site.
        'key' => 'Key',
        'meta_title' => 'SEO title',
        'meta_description' => 'SEO description',
        'is_indexable' => 'Indexed by search engines',
        'updated_by' => 'Last edited by',
        'og_image' => 'Social sharing image',
        'anchor' => 'Anchor',
        'is_visible' => 'Visible',
        'heading' => 'Heading',
        'intro' => 'Introduction',
        'seo_summary' => 'SEO summary',
        'content' => 'Content',
        'options' => 'Options',
        'empty_behaviour' => 'When there is no data',
        'alt' => 'Alternative text',
        'image' => 'Image',
        'category' => 'Category',
        'question' => 'Question',
        'answer' => 'Answer',
        'is_published' => 'Published',
        'audience' => 'Audience',
        'author_name' => 'Author',
        'author_role' => 'Author’s role',
        'context' => 'Context',
        'quote' => 'Quote',
        'video_url' => 'Video link (YouTube)',
        'consent_given_at' => 'Consent recorded at',
        'consent_photo' => 'Photo consent',
        'consent_video' => 'Video consent',
        'consent_note' => 'Consent note',
        'consent_recorded_by' => 'Consent recorded by',
        'consent_document' => 'Consent document',
        'rejection_reason' => 'Reason for rejection',
        'is_featured' => 'Featured',
        'photo' => 'Photo',
        'group' => 'Group',
        'name_latin' => 'Name (Latin script)',
        'linkedin_url' => 'LinkedIn profile',
        'photo_consent_at' => 'Photo consent recorded at',
        'kind' => 'Kind of media',
        'outlet' => 'Media outlet',
        'title' => 'Title',
        'language' => 'Language',
        'url' => 'Link',
        'published_on' => 'Publication date',
        'outlet_logo' => 'Outlet logo',
        'version_name' => 'Version',
        'version_code' => 'Version code',
        'min_android' => 'Minimum Android version',
        'size_bytes' => 'File size',
        'sha256' => 'SHA-256 checksum',
        'changelog' => 'What’s new',
        'published_at' => 'Published at',
        'download_count' => 'Downloads',
        'created_by' => 'Created by',
        'apk' => 'APK file',
        'subject' => 'Subject',
        'assigned_to' => 'Assigned to',
        'handled_at' => 'Handled at',
        'admin_note' => 'Internal note',
        'consented_at' => 'Consent given at',
        'source' => 'Source',
        'confirmation_sent_at' => 'Confirmation sent at',
        'confirmed_at' => 'Confirmed at',
        'event' => 'Event',
        'page' => 'Page',
        'variant' => 'Variant',
        'placement' => 'Placement',
        'visitor_id' => 'Visitor identifier',
        'device' => 'Device',
        'referrer_host' => 'Referring site',
        'utm_source' => 'Campaign source',
        'utm_medium' => 'Campaign medium',
        'utm_campaign' => 'Campaign',
        'space' => 'Space',
        'space_kind' => 'Space type',
        'space_access' => 'How to join',
        'rules' => 'Space rules',
        'cover' => 'Cover image',
        'owner' => 'Space owner',
        'space_role' => 'Role in the space',
        'club_office' => 'Club office',
        'invited_by' => 'Invited by',
        'muted_until' => 'Muted until',
        'joined_at' => 'Joined on',
        'post' => 'Post',
        'post_type' => 'Post type',
        'body' => 'Text',
        'link_url' => 'Link',
        'attachments' => 'Attachments',
        'poll_options' => 'Poll options',
        'poll_allows_multiple' => 'Allow several choices',
        'poll_closes_at' => 'Poll closes on',
        'pinned_at' => 'Pinned on',
        'comments_closed_at' => 'Comments closed on',
        'hidden_at' => 'Hidden on',
        'hidden_by' => 'Hidden by',
        'edited_at' => 'Edited on',
        'parent' => 'Original comment',
        'best_answer_at' => 'Best answer chosen on',
        'label' => 'Label',
        'position' => 'Position',
        'reaction_type' => 'Reaction type',
        'reporter' => 'Reported by',
        'reason' => 'Reason',
        'details' => 'Details',
        'resolved_by' => 'Resolved by',
        'resolved_at' => 'Resolved on',
        'resolution_note' => 'Resolution note',
    ],

];
