<?php

namespace App\Filament\Admin\Resources\Activities\Support;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnershipInterest;
use App\Enums\PartnerTier;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Filament\Admin\Resources\Badges\BadgeResource;
use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Admin\Resources\ContentReports\ContentReportResource;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\FaqItems\FaqItemResource;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use App\Filament\Admin\Resources\News\NewsPostResource;
use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Admin\Resources\Testimonials\TestimonialResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\Activity;
use App\Models\Agreement;
use App\Models\Announcement;
use App\Models\AppRelease;
use App\Models\Badge;
use App\Models\Cause;
use App\Models\Certificate;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\ContentReport;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\Initiative;
use App\Models\Institution;
use App\Models\MediaMention;
use App\Models\MfiJourney;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PartnerApplication;
use App\Models\PitchDay;
use App\Models\Post;
use App\Models\Project;
use App\Models\PublicPage;
use App\Models\Space;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Turns raw activity log entries into readable, translated information: event labels, subject and
 * causer names, links to the subject, and an attribute-by-attribute old → new comparison.
 *
 * Institution scoping (ADR-041, contract §7.2): entries are listed through the App\Models\Activity scope; subjects are
 * resolved through their own model's scope, so a record of another institution is never named or linked (it reads
 * as a deleted record); referenced faculties and departments are looked up through the scope too. The causer is
 * always named (unscoped relation, D19): showing who acted is an audit need. Institution names are public.
 */
final class ActivityPresenter
{
    /**
     * Audited models known to the admin panel: translation key of the label and the resource (null when the model
     * has no resource of its own: page sections are edited through their page).
     *
     * @var array<class-string<Model>, array{label: string, resource: class-string<FilamentResource>|null}>
     */
    public const array SUBJECT_TYPES = [
        User::class => ['label' => 'models.user.singular', 'resource' => UserResource::class],
        Institution::class => ['label' => 'models.institution.singular', 'resource' => InstitutionResource::class],
        Faculty::class => ['label' => 'models.faculty.singular', 'resource' => FacultyResource::class],
        Department::class => ['label' => 'models.department.singular', 'resource' => DepartmentResource::class],
        Cause::class => ['label' => 'models.cause.singular', 'resource' => CauseResource::class],
        Organization::class => ['label' => 'models.organization.singular', 'resource' => OrganizationResource::class],
        PartnerApplication::class => ['label' => 'models.partner_application.singular', 'resource' => PartnerApplicationResource::class],
        RoleModel::class => ['label' => 'models.role.singular', 'resource' => RoleResource::class],
        // Public site (Phase 3): platform-level entries, national administrators only.
        PublicPage::class => ['label' => 'models.public_page.singular', 'resource' => PublicPageResource::class],
        PageSection::class => ['label' => 'models.page_section.singular', 'resource' => null],
        Testimonial::class => ['label' => 'models.testimonial.singular', 'resource' => TestimonialResource::class],
        TeamMember::class => ['label' => 'models.team_member.singular', 'resource' => TeamMemberResource::class],
        FaqItem::class => ['label' => 'models.faq_item.singular', 'resource' => FaqItemResource::class],
        MediaMention::class => ['label' => 'models.media_mention.singular', 'resource' => MediaMentionResource::class],
        AppRelease::class => ['label' => 'models.app_release.singular', 'resource' => AppReleaseResource::class],
        ContactMessage::class => ['label' => 'models.contact_message.singular', 'resource' => ContactMessageResource::class],
        // Community (Phase 4): institution-scoped entries. Posts and comments are moderated from their space.
        Space::class => ['label' => 'models.space.singular', 'resource' => SpaceResource::class],
        Post::class => ['label' => 'models.post.singular', 'resource' => null],
        Comment::class => ['label' => 'models.comment.singular', 'resource' => null],
        ContentReport::class => ['label' => 'models.content_report.singular', 'resource' => ContentReportResource::class],
        // Campus (Phases 5-6): institution-scoped entries (national announcements: national-only).
        Announcement::class => ['label' => 'models.announcement.singular', 'resource' => AnnouncementResource::class],
        Event::class => ['label' => 'models.event.singular', 'resource' => EventResource::class],
        Initiative::class => ['label' => 'models.initiative.singular', 'resource' => InitiativeResource::class],
        // Projects and incubator (Phase 7): institution-scoped entries.
        Project::class => ['label' => 'models.project.singular', 'resource' => ProjectResource::class],
        MfiJourney::class => ['label' => 'models.mfi_journey.singular', 'resource' => MfiJourneyResource::class],
        PitchDay::class => ['label' => 'models.pitch_day.singular', 'resource' => PitchDayResource::class],
        // Outreach (Phase 8): agreements, news, newsletter issues and badges are platform-level; certificates are
        // institution-scoped.
        Agreement::class => ['label' => 'models.agreement.singular', 'resource' => AgreementResource::class],
        NewsPost::class => ['label' => 'models.news_post.singular', 'resource' => NewsPostResource::class],
        NewsletterIssue::class => ['label' => 'models.newsletter_issue.singular', 'resource' => NewsletterIssueResource::class],
        Certificate::class => ['label' => 'models.certificate.singular', 'resource' => CertificateResource::class],
        Badge::class => ['label' => 'models.badge.singular', 'resource' => BadgeResource::class],
    ];

    /**
     * Events written by the models, the admin workflows, the partner portal, the alumni actions and the institution
     * layer (contract §7.2).
     *
     * @var list<string>
     */
    public const array EVENTS = [
        'created',
        'updated',
        'deleted',
        'restored',
        'approved',
        'rejected',
        'suspended',
        'reactivated',
        'access_updated',
        'impersonation_started',
        'impersonation_ended',
        'permissions_granted',
        'permissions_revoked',
        'invitation_sent',
        'invitation_accepted',
        'withdrawn',
        'contact_anonymised',
        'expired',
        'graduated',
        'graduation_reverted',
        'institution_changed',
        // Public site (Phase 3): testimonial and team workflows, section reorder, subscriber export.
        'archived',
        'consent_withdrawn',
        'reordered',
        'exported',
        // Community (Phase 4): moderation of posts and comments, members of a space.
        'hidden',
        'unhidden',
        'auto_hidden',
        'removed',
        'reports_dismissed',
        'reports_actioned',
        'member_banned',
        'member_unbanned',
        'member_muted',
        'role_changed',
        'ownership_transferred',
        // Volunteering (Phases 5-6): manual entries on the initiative, properties.hour_uuid.
        'hours_approved',
        'hours_rejected',
        // Projects and incubator (Phase 7): manual entries on the project, the journey and the pitch day.
        'status_changed',
        'reviewers_assigned',
        'voting_opened',
        'voting_closed',
        'stage_approved',
        'stage_returned',
        'pitch_closed',
        // Outreach (Phase 8): manual entries (bulk certificates on the event, initiative or project; points and
        // badges on the member).
        'newsletter_sent',
        'certificate_issued_bulk',
        'certificate_revoked',
        'badge_awarded',
        'badge_revoked',
        'points_adjusted',
        'agreement_primary_set',
        'talent_hidden',
    ];

    /**
     * Event of a member moved to another institution (User::INSTITUTION_CHANGED_EVENT): `properties.from` / `to`.
     */
    public const string INSTITUTION_CHANGED = User::INSTITUTION_CHANGED_EVENT;

    /**
     * Log of the settings changes (SettingsServiceProvider::ACTIVITY_LOG): entries without a subject whose
     * `properties.group` names the settings group.
     */
    public const string SETTINGS_LOG = 'settings';

    /**
     * Attributes stored as raw JSON translations (`useAttributeRawValues()` on the models).
     *
     * @var list<string>
     */
    private const array TRANSLATABLE_ATTRIBUTES = ['name', 'short_name', 'description', 'city'];

    /**
     * Boolean attributes shown as yes/no.
     *
     * @var list<string>
     */
    private const array BOOLEAN_ATTRIBUTES = [
        'is_active',
        'is_public',
        'email_verified',
        'restrict_email_domains',
        'registration_open',
        'teachers_require_approval',
        'staff_require_approval',
    ];

    public static function eventLabel(?string $event): string
    {
        if (blank($event)) {
            return __('admin.activities.events.other');
        }

        $key = "admin.activities.events.{$event}";

        return Lang::has($key) ? __($key) : Str::headline($event);
    }

    public static function eventColor(?string $event): string
    {
        return match ($event) {
            'created', 'approved', 'reactivated', 'restored', 'permissions_granted', 'invitation_accepted', 'graduated', 'unhidden', 'member_unbanned', 'hours_approved', 'stage_approved', 'pitch_closed', 'newsletter_sent', 'certificate_issued_bulk', 'badge_awarded' => 'success',
            'updated', 'access_updated', 'invitation_sent', 'institution_changed', 'graduation_reverted', 'reordered', 'role_changed', 'ownership_transferred', 'reports_dismissed', 'status_changed', 'reviewers_assigned', 'voting_opened', 'voting_closed', 'points_adjusted', 'agreement_primary_set' => 'info',
            'deleted', 'rejected', 'suspended', 'permissions_revoked', 'withdrawn', 'consent_withdrawn', 'removed', 'member_banned', 'hours_rejected', 'stage_returned', 'certificate_revoked', 'badge_revoked' => 'danger',
            'impersonation_started', 'impersonation_ended', 'contact_anonymised', 'expired', 'archived', 'exported', 'hidden', 'auto_hidden', 'reports_actioned', 'member_muted', 'talent_hidden' => 'warning',
            default => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function eventOptions(): array
    {
        $options = [];

        foreach (self::EVENTS as $event) {
            $options[$event] = self::eventLabel($event);
        }

        return $options;
    }

    public static function subjectTypeLabel(?string $subjectType): ?string
    {
        if (blank($subjectType)) {
            return null;
        }

        $class = Relation::getMorphedModel($subjectType) ?? $subjectType;
        $label = self::SUBJECT_TYPES[$class]['label'] ?? null;

        return $label !== null ? __($label) : class_basename($subjectType);
    }

    /**
     * @return array<string, string>
     */
    public static function subjectTypeOptions(): array
    {
        $options = [];

        foreach (self::SUBJECT_TYPES as $class => $type) {
            $options[Relation::getMorphAlias($class)] = __($type['label']);
        }

        return $options;
    }

    /**
     * The settings group of a settings entry (general, branding…), or null for other entries.
     */
    public static function settingsGroup(Activity $activity): ?string
    {
        if ($activity->log_name !== self::SETTINGS_LOG) {
            return null;
        }

        $group = $activity->getProperty('group');

        return is_string($group) && $group !== '' ? $group : null;
    }

    /**
     * Type label of the subject column: the model, or "Settings" for settings entries (they have no subject).
     */
    public static function subjectColumnLabel(Activity $activity): ?string
    {
        if (self::settingsGroup($activity) !== null) {
            return __('navigation.groups.settings');
        }

        return self::subjectTypeLabel($activity->subject_type);
    }

    /**
     * Name of the subject, or a placeholder when it has been deleted since (or belongs to another institution).
     * Settings entries are named after their settings group.
     */
    public static function subjectTitle(Activity $activity): ?string
    {
        if (($group = self::settingsGroup($activity)) !== null) {
            $key = "settings.groups.{$group}";

            return Lang::has($key) ? __($key) : Str::headline($group);
        }

        if (blank($activity->subject_type)) {
            return null;
        }

        $subject = $activity->subject;

        return match (true) {
            $subject instanceof User => $subject->display_name,
            $subject instanceof Faculty, $subject instanceof Department, $subject instanceof Cause,
            $subject instanceof Institution, $subject instanceof Organization => $subject->name,
            $subject instanceof PartnerApplication => $subject->organization_name,
            $subject instanceof RoleModel => Role::tryFrom($subject->name)?->getLabel() ?? $subject->name,
            $subject instanceof PublicPage => $subject->key->getLabel(),
            $subject instanceof PageSection => $subject->type->getLabel(),
            $subject instanceof AppRelease => $subject->version_name,
            $subject instanceof Space => $subject->name,
            $subject instanceof Announcement, $subject instanceof Event, $subject instanceof Initiative,
            $subject instanceof Project, $subject instanceof PitchDay => $subject->title,
            $subject instanceof MfiJourney => $subject->venture_name ?? $subject->student->display_name ?? '#'.$subject->getKey(),
            $subject instanceof Agreement, $subject instanceof NewsPost => (string) $subject->getTranslation('title', app()->getLocale()),
            $subject instanceof Badge => (string) $subject->getTranslation('name', app()->getLocale()),
            $subject instanceof NewsletterIssue => $subject->subject,
            $subject instanceof Certificate => $subject->code,
            // Other subjects (contact messages, testimonials, team members…) by number: no personal data in the log.
            $subject instanceof Model => '#'.$subject->getKey(),
            default => __('admin.activities.deleted_subject'),
        };
    }

    /**
     * "Type · name" of the subject.
     */
    public static function subjectSummary(Activity $activity): ?string
    {
        $type = self::subjectColumnLabel($activity);

        if ($type === null) {
            return null;
        }

        return $type.' · '.self::subjectTitle($activity);
    }

    /**
     * Admin page of the subject (view page, else edit page) when the current member may open it (resource policies).
     */
    public static function subjectUrl(Activity $activity): ?string
    {
        $subject = $activity->subject;

        if (! $subject instanceof Model) {
            return null;
        }

        $resource = self::SUBJECT_TYPES[$subject::class]['resource'] ?? null;

        if ($resource === null) {
            return null;
        }

        if ($resource::hasPage('view') && $resource::canView($subject)) {
            return $resource::getUrl('view', ['record' => $subject]);
        }

        if ($resource::hasPage('edit') && $resource::canEdit($subject)) {
            return $resource::getUrl('edit', ['record' => $subject]);
        }

        return null;
    }

    public static function causerName(Activity $activity): string
    {
        $causer = $activity->causer;

        if ($causer instanceof User) {
            return $causer->display_name;
        }

        if (filled($activity->causer_id)) {
            return __('admin.activities.deleted_causer');
        }

        return self::isApplicantWithdrawal($activity)
            ? __('admin.activities.applicant')
            : __('admin.activities.system');
    }

    /**
     * Applicants withdraw through the signed link of their acknowledgement e-mail, without an account, so the
     * `withdrawn` entry has no causer (WithdrawPartnerApplicationController): it is the applicant's own action.
     */
    protected static function isApplicantWithdrawal(Activity $activity): bool
    {
        return $activity->event === 'withdrawn'
            && $activity->subject_type !== null
            && (Relation::getMorphedModel($activity->subject_type) ?? $activity->subject_type) === PartnerApplication::class;
    }

    /**
     * The reason given for a status decision, if any.
     */
    public static function reason(Activity $activity): ?string
    {
        $reason = $activity->getProperty('reason');

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    /**
     * Labels of the changed attributes, for the table summary.
     *
     * @return list<string>
     */
    public static function changedAttributeLabels(Activity $activity): array
    {
        return array_values(array_map(
            fn (string $attribute): string => self::activityAttributeLabel($activity, $attribute),
            self::changedAttributes($activity),
        ));
    }

    /**
     * Attribute-by-attribute comparison. Each value is a list of lines (one per language for translations).
     *
     * @return list<array{attribute: string, label: string, old: list<array{text: string, locale: ?string, swatch: ?string}>, new: list<array{text: string, locale: ?string, swatch: ?string}>}>
     */
    public static function changes(Activity $activity): array
    {
        [$new, $old] = self::changeSets($activity);

        $rows = [];

        foreach (self::changedAttributes($activity) as $attribute) {
            $rows[] = [
                'attribute' => $attribute,
                'label' => self::activityAttributeLabel($activity, $attribute),
                'old' => array_key_exists($attribute, $old) ? self::formatValue($attribute, $old[$attribute], $activity->subject_type) : [],
                'new' => array_key_exists($attribute, $new) ? self::formatValue($attribute, $new[$attribute], $activity->subject_type) : [],
            ];
        }

        return $rows;
    }

    /**
     * Label of a changed attribute in the context of its entry: settings properties are labelled like the
     * fields of their settings page, model attributes like the model fields.
     */
    public static function activityAttributeLabel(Activity $activity, string $attribute): string
    {
        $group = self::settingsGroup($activity);

        if ($group !== null && ($label = self::settingsAttributeLabel($group, $attribute)) !== null) {
            return $label;
        }

        return self::attributeLabel($attribute, $activity->subject_type);
    }

    public static function attributeLabel(string $attribute, ?string $subjectType = null): string
    {
        $subjectClass = $subjectType !== null ? (Relation::getMorphedModel($subjectType) ?? $subjectType) : null;

        $key = match ($attribute) {
            'name' => $subjectClass === User::class ? 'models.attributes.name' : 'admin.fields.name',
            'institution_id' => 'models.attributes.institution',
            'faculty_id' => 'models.attributes.faculty',
            'department_id' => 'models.attributes.department',
            'organization_id' => 'models.attributes.organization',
            'user_id' => 'models.user.singular',
            'email_verified' => 'admin.users.fields.email_verified',
            default => "models.attributes.{$attribute}",
        };

        return Lang::has($key) ? __($key) : Str::headline($attribute);
    }

    /**
     * @return list<array{text: string, locale: ?string, swatch: ?string}>
     */
    public static function formatValue(string $attribute, mixed $value, ?string $subjectType = null): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [self::line(__('admin.activities.changes.empty_value'))];
        }

        if (in_array($attribute, self::TRANSLATABLE_ATTRIBUTES, true) && ($translations = self::translations($value)) !== null) {
            return $translations;
        }

        if (in_array($attribute, self::BOOLEAN_ATTRIBUTES, true)) {
            return [self::line((bool) $value ? __('admin.common.yes') : __('admin.common.no'))];
        }

        $subjectClass = $subjectType !== null ? (Relation::getMorphedModel($subjectType) ?? $subjectType) : null;

        return match ($attribute) {
            'status' => [self::line(self::statusLabel($value, $subjectClass))],
            'locale' => [self::line(Locale::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'member_type' => [self::line(MemberType::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'level' => [self::line(AcademicLevel::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'visibility' => [self::line(ProfileVisibility::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'type', 'organization_type' => [self::line(OrganizationType::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'tier' => [self::line(PartnerTier::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'interests' => [self::line(implode(__('admin.common.list_separator'), array_map(
                fn (mixed $interest): string => PartnershipInterest::tryFrom((string) $interest)?->getLabel() ?? (string) $interest,
                (array) $value,
            )))],
            'roles' => [self::line(implode(__('admin.common.list_separator'), array_map(
                fn (mixed $role): string => Role::tryFrom((string) $role)?->getLabel() ?? (string) $role,
                (array) $value,
            )))],
            'institution_id' => [self::line(self::institutionName($value))],
            'faculty_id' => [self::line(self::facultyName($value))],
            'department_id' => [self::line(self::departmentName($value))],
            'color', 'primary_color', 'secondary_color', 'accent_color' => [self::line((string) $value, swatch: preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $value) === 1 ? (string) $value : null)],
            default => self::genericValue($value),
        };
    }

    /**
     * Any other value: yes/no for booleans, one line per language for translations (settings texts are
     * arrays keyed by locale), a comma-separated list for lists of scalars, JSON for the rest.
     *
     * @return list<array{text: string, locale: ?string, swatch: ?string}>
     */
    protected static function genericValue(mixed $value): array
    {
        if (is_bool($value)) {
            return [self::line($value ? __('admin.common.yes') : __('admin.common.no'))];
        }

        if (is_array($value) && ! array_is_list($value) && array_intersect_key($value, array_flip(Locale::values())) !== []) {
            return self::translations($value) ?? [self::line(__('admin.activities.changes.empty_value'))];
        }

        if (is_array($value) && array_is_list($value) && array_filter($value, is_scalar(...)) === $value) {
            return [self::line(implode(__('admin.common.list_separator'), array_map(strval(...), $value)))];
        }

        return [self::line(is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE))];
    }

    /**
     * Status of a member account or of a partner application, by subject type.
     */
    protected static function statusLabel(mixed $value, ?string $subjectClass): string
    {
        $status = $subjectClass === PartnerApplication::class
            ? PartnerApplicationStatus::tryFrom((string) $value)
            : AccountStatus::tryFrom((string) $value);

        return $status?->getLabel() ?? (string) $value;
    }

    /**
     * Label of a settings property, as its settings page shows it (the `settings` translation group), or
     * null when the page has none.
     */
    protected static function settingsAttributeLabel(string $group, string $attribute): ?string
    {
        $keys = [
            "settings.{$group}.fields.{$attribute}.label",
            "settings.{$group}.fields.{$attribute}",
            "settings.{$group}.modules.{$attribute}.label",
        ];

        if ($attribute === 'social_links') {
            $keys[] = "settings.{$group}.sections.social.heading";
        }

        foreach ($keys as $key) {
            if (Lang::has($key) && is_string($label = __($key))) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Name of an institution referenced by id, or the id when it no longer exists. Institution names are public.
     */
    protected static function institutionName(mixed $id): string
    {
        $name = is_numeric($id) ? InstitutionFields::name((int) $id) : null;

        return $name ?? '#'.(is_scalar($id) ? $id : '');
    }

    /**
     * Name of a faculty referenced by id (department entries), or the id when it no longer exists or belongs to
     * another institution (scoped look-up).
     */
    protected static function facultyName(mixed $id): string
    {
        $faculty = is_numeric($id) ? Faculty::query()->whereKey((int) $id)->first() : null;

        return $faculty instanceof Faculty ? $faculty->name : '#'.(is_scalar($id) ? $id : '');
    }

    /**
     * Name of a department referenced by id, or the id when it no longer exists or belongs to another institution.
     */
    protected static function departmentName(mixed $id): string
    {
        $department = is_numeric($id) ? Department::query()->whereKey((int) $id)->first() : null;

        return $department instanceof Department ? $department->name : '#'.(is_scalar($id) ? $id : '');
    }

    /**
     * @return list<string>
     */
    protected static function changedAttributes(Activity $activity): array
    {
        [$new, $old] = self::changeSets($activity);

        /** @var list<string> $attributes */
        $attributes = array_values(array_unique([...array_keys($new), ...array_keys($old)]));

        return $attributes;
    }

    /**
     * New and old values: the entry's attribute changes, or, for a move to another institution (written with
     * `properties.from` / `to`), the institution change.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected static function changeSets(Activity $activity): array
    {
        if ($activity->event === self::INSTITUTION_CHANGED) {
            return [
                ['institution_id' => $activity->getProperty('to')],
                ['institution_id' => $activity->getProperty('from')],
            ];
        }

        $changes = $activity->attribute_changes;

        $new = $changes?->get('attributes');
        $old = $changes?->get('old');

        return [is_array($new) ? $new : [], is_array($old) ? $old : []];
    }

    /**
     * Raw JSON (or array) translations as one line per language, Arabic first.
     *
     * @return list<array{text: string, locale: ?string, swatch: ?string}>|null
     */
    protected static function translations(mixed $value): ?array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (! is_array($decoded)) {
                return null;
            }

            $value = $decoded;
        }

        if (! is_array($value) || array_is_list($value)) {
            return null;
        }

        $lines = [];

        foreach (Locale::cases() as $locale) {
            $translation = $value[$locale->value] ?? null;

            if (is_string($translation) && $translation !== '') {
                $lines[] = self::line($translation, $locale->value);
            }
        }

        return $lines === [] ? [self::line(__('admin.activities.changes.empty_value'))] : $lines;
    }

    /**
     * @return array{text: string, locale: ?string, swatch: ?string}
     */
    protected static function line(string $text, ?string $locale = null, ?string $swatch = null): array
    {
        return ['text' => $text, 'locale' => $locale, 'swatch' => $swatch];
    }
}
