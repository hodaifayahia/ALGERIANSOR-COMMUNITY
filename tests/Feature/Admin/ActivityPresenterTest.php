<?php

use App\Enums\Locale;
use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * The audit trail presents every event and subject type the platform writes (contract §7.2), in the three languages,
 * and never names a record of another institution.
 */

it('labels every event of the audit trail in every language', function (Locale $locale): void {
    foreach (ActivityPresenter::EVENTS as $event) {
        expect(Lang::has("admin.activities.events.{$event}", $locale->value, false))
            ->toBeTrue("Missing {$locale->value} label for the event [{$event}].");
    }

    expect(ActivityPresenter::EVENTS)->toContain(
        'approved', 'rejected', 'invitation_sent', 'invitation_accepted', 'withdrawn', 'contact_anonymised', 'expired',
        'graduated', 'graduation_reverted', 'institution_changed',
        'hidden', 'unhidden', 'auto_hidden', 'removed', 'reports_dismissed', 'reports_actioned', 'member_banned',
        'member_unbanned', 'member_muted', 'role_changed', 'ownership_transferred', 'hours_approved', 'hours_rejected',
        'status_changed', 'reviewers_assigned', 'voting_opened', 'voting_closed', 'stage_approved', 'stage_returned',
        'pitch_closed', 'newsletter_sent', 'certificate_issued_bulk', 'certificate_revoked', 'badge_awarded',
        'badge_revoked', 'points_adjusted', 'agreement_primary_set', 'talent_hidden',
    );
})->with(Locale::cases());

it('labels and links every audited subject type', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $subjects = [
        'models.user.singular' => createUser(Role::Student),
        'models.institution.singular' => Institution::primary(),
        'models.faculty.singular' => Faculty::factory()->create(),
        'models.department.singular' => Department::factory()->create(),
        'models.cause.singular' => Cause::factory()->create(),
        'models.organization.singular' => Organization::factory()->create(),
        'models.partner_application.singular' => PartnerApplication::factory()->create(),
        'models.role.singular' => RoleModel::findByName(Role::Teacher->value),
        'models.public_page.singular' => PublicPage::factory()->forKey(PublicPageKey::Home)->create(),
        'models.page_section.singular' => PageSection::factory()->create(),
        'models.testimonial.singular' => Testimonial::factory()->create(),
        'models.team_member.singular' => TeamMember::factory()->create(),
        'models.faq_item.singular' => FaqItem::factory()->create(),
        'models.media_mention.singular' => MediaMention::factory()->create(),
        'models.app_release.singular' => AppRelease::factory()->create(),
        'models.contact_message.singular' => ContactMessage::factory()->create(),
        'models.space.singular' => Space::factory()->create(),
        'models.post.singular' => Post::factory()->create(),
        'models.comment.singular' => Comment::factory()->create(),
        'models.content_report.singular' => ContentReport::factory()->create(),
        'models.announcement.singular' => Announcement::factory()->create(),
        'models.event.singular' => Event::factory()->create(),
        'models.initiative.singular' => Initiative::factory()->create(),
        'models.project.singular' => Project::factory()->create(),
        'models.mfi_journey.singular' => MfiJourney::factory()->create(),
        'models.pitch_day.singular' => PitchDay::factory()->create(),
        'models.agreement.singular' => Agreement::factory()->create(),
        'models.news_post.singular' => NewsPost::factory()->create(),
        'models.newsletter_issue.singular' => NewsletterIssue::factory()->create(),
        'models.certificate.singular' => Certificate::factory()->create(),
        'models.badge.singular' => Badge::factory()->create(),
    ];

    expect(array_values(array_map(fn (array $type): string => $type['label'], ActivityPresenter::SUBJECT_TYPES)))
        ->toEqualCanonicalizing(array_keys($subjects));

    foreach ($subjects as $label => $subject) {
        $entry = activity()->performedOn($subject)->event('updated')->log('updated');
        $entry = Activity::query()->with('subject')->findOrFail($entry->id);

        expect(ActivityPresenter::subjectColumnLabel($entry))->toBe(__($label))
            ->and(ActivityPresenter::subjectTitle($entry))->not->toBe(__('admin.activities.deleted_subject'))
            ->and(ActivityPresenter::subjectTypeOptions())->toHaveKey(Relation::getMorphAlias($subject::class));
    }
});

it('labels public site entries in Arabic, names pages and sections, and never names a contact message sender', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    app()->setLocale(Locale::Ar->value);

    $testimonial = Testimonial::factory()->create();
    $section = PageSection::factory()->forType(SectionType::Faq)->create();
    $message = ContactMessage::factory()->create(['name' => 'Visiteur Privé']);

    $entry = fn (Model $subject, string $event): Activity => Activity::query()->with('subject')
        ->findOrFail(activity()->performedOn($subject)->event($event)->log($event)?->id);

    $archived = $entry($testimonial, 'archived');
    $sectionEntry = $entry($section, 'updated');
    $pageEntry = $entry($section->page, 'reordered');
    $messageEntry = $entry($message, 'updated');

    expect(ActivityPresenter::subjectColumnLabel($archived))->toBe(__('models.testimonial.singular'))
        ->and(ActivityPresenter::subjectColumnLabel($archived))->not->toBe('Testimonial')
        ->and(ActivityPresenter::eventLabel('archived'))->toBe(__('admin.activities.events.archived'))
        ->and(ActivityPresenter::subjectTypeOptions())->toHaveKey(Relation::getMorphAlias(Testimonial::class), __('models.testimonial.singular'))
        ->and(ActivityPresenter::subjectTitle($sectionEntry))->toBe(SectionType::Faq->getLabel())
        ->and(ActivityPresenter::subjectUrl($sectionEntry))->toBeNull()
        ->and(ActivityPresenter::subjectTitle($pageEntry))->toBe($section->page->key->getLabel())
        ->and(ActivityPresenter::subjectUrl($pageEntry))->not->toBeNull()
        ->and(ActivityPresenter::subjectTitle($messageEntry))->toBe('#'.$message->id)
        ->and(ActivityPresenter::subjectSummary($messageEntry))->not->toContain('Visiteur Privé');
});

it('names partner applications and organisations, and reads their enums', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $application = PartnerApplication::factory()->create(['organization_name' => 'Coopérative Tafilelt (démo)']);

    $entry = activity()
        ->performedOn($application)
        ->event('approved')
        ->withChanges([
            'attributes' => ['status' => PartnerApplicationStatus::Approved->value, 'organization_type' => OrganizationType::Cooperative->value],
            'old' => ['status' => PartnerApplicationStatus::Pending->value],
        ])
        ->log('approved');
    $entry = Activity::query()->with('subject')->findOrFail($entry->id);

    $changes = collect(ActivityPresenter::changes($entry))->keyBy('attribute');

    expect(ActivityPresenter::subjectTitle($entry))->toBe('Coopérative Tafilelt (démo)')
        ->and(ActivityPresenter::eventLabel('approved'))->toBe(__('admin.activities.events.approved'))
        ->and($changes['status']['new'][0]['text'])->toBe(PartnerApplicationStatus::Approved->getLabel())
        ->and($changes['status']['old'][0]['text'])->toBe(PartnerApplicationStatus::Pending->getLabel())
        ->and($changes['organization_type']['new'][0]['text'])->toBe(OrganizationType::Cooperative->getLabel());
});

it('names the applicant as the author of a withdrawal and the system for other causer-less entries', function (): void {
    $application = PartnerApplication::factory()->create();

    $withdrawn = activity()->causedByAnonymous()->performedOn($application)->event('withdrawn')->log('withdrawn');
    $expired = activity()->causedByAnonymous()->performedOn($application)->event('expired')->log('expired');

    $entries = Activity::query()->withoutGlobalScopes()->with('causer')->whereKey([$withdrawn?->id, $expired?->id])->get()->keyBy('id');

    expect(ActivityPresenter::causerName($entries[$withdrawn?->id]))->toBe(__('admin.activities.applicant'))
        ->and(ActivityPresenter::causerName($entries[$expired?->id]))->toBe(__('admin.activities.system'));
});

it('presents a move to another institution as an institution change', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $other = createInstitution();
    $student = createUser(Role::Student);

    $student->update(['institution_id' => $other->id]);

    $entry = Activity::query()->where('event', User::INSTITUTION_CHANGED_EVENT)->sole();
    $changes = ActivityPresenter::changes($entry);

    expect(ActivityPresenter::eventLabel($entry->event))->toBe(__('admin.activities.events.institution_changed'))
        ->and(ActivityPresenter::changedAttributeLabels($entry))->toBe([__('models.attributes.institution')])
        ->and($changes[0]['old'][0]['text'])->toBe(primaryInstitution()->name)
        ->and($changes[0]['new'][0]['text'])->toBe($other->name);
});

it('never names or links a record of another institution', function (): void {
    $other = createInstitution();
    $foreignFaculty = Faculty::factory()->forInstitution($other)->create();
    $foreignDepartment = Department::factory()->create(['faculty_id' => $foreignFaculty->id]);
    $ownDepartment = Department::factory()->create();

    // An entry of A that references B's faculty and department in its changes.
    $entry = activity()
        ->performedOn($ownDepartment)
        ->event('updated')
        ->withChanges(['attributes' => ['faculty_id' => $foreignFaculty->id, 'department_id' => $foreignDepartment->id]])
        ->log('updated');

    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

    $entry = Activity::query()->with('subject')->findOrFail($entry->id);
    $changes = collect(ActivityPresenter::changes($entry))->keyBy('attribute');

    expect($changes['faculty_id']['new'][0]['text'])->toBe('#'.$foreignFaculty->id)
        ->and($changes['department_id']['new'][0]['text'])->toBe('#'.$foreignDepartment->id)
        ->and(ActivityPresenter::subjectTitle($entry))->toBe($ownDepartment->name);

    // An entry about B's faculty, read by a national administrator, is named and linked.
    $foreign = Activity::withoutGlobalScopes()->where('subject_type', $foreignFaculty->getMorphClass())->where('subject_id', $foreignFaculty->id)->firstOrFail();

    expect(Activity::query()->whereKey($foreign->id)->exists())->toBeFalse();

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $foreign = Activity::query()->with('subject')->findOrFail($foreign->id);

    expect(ActivityPresenter::subjectTitle($foreign))->toBe($foreignFaculty->name)
        ->and(ActivityPresenter::subjectUrl($foreign))->not->toBeNull();
});
