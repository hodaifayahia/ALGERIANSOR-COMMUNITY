<?php

namespace Tests\Feature\Outreach\Support;

use App\Enums\HoursStatus;
use App\Enums\Locale;
use App\Models\Agreement;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\Institution;
use App\Models\NewsletterSubscriber;
use App\Models\NewsPost;
use App\Models\Organization;
use App\Models\Project;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Settings\FeatureSettings;
use App\Support\Institutions\CurrentInstitution;
use Database\Seeders\BadgeSeeder;

/**
 * Outreach fixture of the Phase 8 contract §13: institutions A (the primary one) and B, each with
 *
 * - members: an institution administrator, a teacher, the students `owner` (talent profile visible to the
 *   institution), `publicStudent` (public profile with consent), `privateStudent` (private profile) and `outsider`
 *   (no profile);
 * - an ended event with a checked-in registration of `owner`, an initiative with approved hours of `owner`, an
 *   accepted project led by `owner`;
 *
 * plus a national administrator, a media cell member (institution A), a partner with its organisation, one agreement
 * of that organisation, one of another organisation and the primary (ASR) agreement; one published and one draft
 * news post; confirmed subscribers in Arabic and French and one pending; the default badges (BadgeSeeder). Built
 * unrestricted with every Phase 8 module on, before anyone signs in.
 */
final class OutreachWorld
{
    public Institution $a;

    public Institution $b;

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, User> */
    public array $teacher = [];

    /** @var array<string, User> */
    public array $owner = [];

    /** @var array<string, User> */
    public array $publicStudent = [];

    /** @var array<string, User> */
    public array $privateStudent = [];

    /** @var array<string, User> */
    public array $outsider = [];

    /** @var array<string, TalentProfile> */
    public array $ownerProfile = [];

    /** @var array<string, TalentProfile> */
    public array $publicProfile = [];

    /** @var array<string, TalentProfile> */
    public array $privateProfile = [];

    /** @var array<string, Event> */
    public array $event = [];

    /** @var array<string, Initiative> */
    public array $initiative = [];

    /** @var array<string, Project> */
    public array $project = [];

    public User $national;

    public User $mediaCell;

    public User $partner;

    public Organization $organization;

    public Agreement $partnerAgreement;

    public Agreement $otherAgreement;

    public Agreement $primaryAgreement;

    public NewsPost $publishedPost;

    public NewsPost $draftPost;

    /** @var list<NewsletterSubscriber> */
    public array $subscribers = [];

    public static function create(): self
    {
        $features = app(FeatureSettings::class);
        foreach (['talents', 'agreements', 'news', 'newsletter', 'gamification', 'events', 'initiatives', 'projects'] as $feature) {
            $features->{$feature} = true;
        }
        $features->save();

        return CurrentInstitution::instance()->runUnrestricted(function (): self {
            (new BadgeSeeder)->run();

            $world = new self;
            $world->a = Institution::primary();
            $world->b = Institution::factory()->create();

            foreach (['a' => $world->a, 'b' => $world->b] as $key => $institution) {
                $world->build($key, $institution);
            }

            $world->national = User::factory()->admin()->withTwoFactor()->create();
            $world->mediaCell = User::factory()->forInstitution($world->a)->student()->mediaCell()->create();

            $world->organization = Organization::factory()->create();
            $world->partner = User::factory()->partner($world->organization)->create();
            $world->partnerAgreement = Agreement::factory()->forOrganization($world->organization)->signed()->create([
                'institution_id' => $world->a->getKey(),
                'responsible_persons' => 'مسؤول المتابعة: الأستاذ كريم بوعلام',
            ]);
            $world->otherAgreement = Agreement::factory()->forOrganization(Organization::factory()->create())->create();
            $world->primaryAgreement = Agreement::factory()->primary()->create();

            $world->publishedPost = NewsPost::factory()->featured()->create(['slug' => 'launch-of-the-platform']);
            $world->draftPost = NewsPost::factory()->draft()->create(['slug' => 'draft-article']);

            $world->subscribers = [
                NewsletterSubscriber::factory()->confirmed()->create(['locale' => Locale::Ar]),
                NewsletterSubscriber::factory()->confirmed()->create(['locale' => Locale::Fr]),
                NewsletterSubscriber::factory()->create(['locale' => Locale::Ar]),
            ];

            return $world;
        });
    }

    /**
     * Every member of the fixture, keyed by a label.
     *
     * @return array<string, User>
     */
    public function everyone(): array
    {
        $users = ['national' => $this->national, 'mediaCell' => $this->mediaCell, 'partner' => $this->partner];

        foreach (['a', 'b'] as $key) {
            foreach (['admin', 'teacher', 'owner', 'publicStudent', 'privateStudent', 'outsider'] as $role) {
                $users[$role.'.'.$key] = $this->{$role}[$key];
            }
        }

        return $users;
    }

    public static function moduleOff(string $feature): void
    {
        $settings = app(FeatureSettings::class);
        $settings->{$feature} = false;
        $settings->save();
    }

    private function build(string $key, Institution $institution): void
    {
        $users = User::factory()->forInstitution($institution);

        $this->admin[$key] = $users->institutionAdmin()->withTwoFactor()->create();
        $this->teacher[$key] = $users->teacher()->create();
        $this->owner[$key] = $users->student()->create();
        $this->publicStudent[$key] = $users->student()->create();
        $this->privateStudent[$key] = $users->student()->create();
        $this->outsider[$key] = $users->student()->create();

        $this->ownerProfile[$key] = TalentProfile::factory()->forUser($this->owner[$key])->create();
        $this->publicProfile[$key] = TalentProfile::factory()->forUser($this->publicStudent[$key])->public()->create();
        $this->privateProfile[$key] = TalentProfile::factory()->forUser($this->privateStudent[$key])->private()->create();

        $this->event[$key] = Event::factory()->forInstitution($institution)->organisedBy($this->teacher[$key])->published()->past()->create();
        // Older data that earned no points: checked in / approved quietly, bypassing P9-I's award on create.
        EventRegistration::factory()->create([
            'event_id' => $this->event[$key]->getKey(),
            'user_id' => $this->owner[$key]->getKey(),
        ])->forceFill(['checked_in_at' => now()])->saveQuietly();

        $this->initiative[$key] = Initiative::factory()->forInstitution($institution)->supervisedBy($this->teacher[$key])->open()->create();
        InitiativeVolunteer::factory()->create([
            'initiative_id' => $this->initiative[$key]->getKey(),
            'user_id' => $this->owner[$key]->getKey(),
        ]);
        VolunteerHour::factory()->create([
            'institution_id' => $institution->getKey(),
            'initiative_id' => $this->initiative[$key]->getKey(),
            'user_id' => $this->owner[$key]->getKey(),
            'reviewed_by' => $this->teacher[$key]->getKey(),
        ])->forceFill(['status' => HoursStatus::Approved, 'reviewed_at' => now()])->saveQuietly();

        $this->project[$key] = Project::factory()->forInstitution($institution)->withTeam($this->owner[$key])->accepted()->create();
    }
}
