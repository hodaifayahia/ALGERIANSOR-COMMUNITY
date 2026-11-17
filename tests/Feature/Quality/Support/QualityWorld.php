<?php

namespace Tests\Feature\Quality\Support;

use App\Models\Announcement;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\Institution;
use App\Models\NewsPost;
use App\Models\Organization;
use App\Models\Post;
use App\Models\Project;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Settings\FeatureSettings;
use App\Support\Community\CommunityAccess;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;

/**
 * Quality fixture of the Phase 9 contract §13: institutions A (the primary one) and B, each with
 *
 * - members: an institution administrator, a teacher, the student `member` (in both spaces, talent profile visible
 *   to the institution) and, in A only, the student `outsiderA` (in no space);
 * - an open and an invite-only space owned by the teacher, each with a post of `member`;
 * - a published and a draft event organised by the teacher, a checked-in registration of `member` on the published one;
 * - an open initiative supervised by the teacher with approved hours of `member`;
 * - an accepted project led by `member` and a public (showcased) one of another student;
 * - an announcement for all members of the institution;
 * - a certificate of `member`;
 *
 * plus a national administrator, a media cell member (institution A), a partner with its organisation, one published
 * and one draft news post. Every searchable text contains «زيتون» and the institution marker (`A`/`B`, `N` for the
 * platform-level news) so one term hits every type. Built unrestricted with every module on, before anyone signs in.
 */
final class QualityWorld
{
    public const string TERM = 'زيتون';

    public Institution $a;

    public Institution $b;

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, User> */
    public array $teacher = [];

    /** @var array<string, User> */
    public array $member = [];

    public User $outsiderA;

    public User $national;

    public User $mediaCell;

    public User $partner;

    public Organization $organization;

    /** @var array<string, Space> */
    public array $openSpace = [];

    /** @var array<string, Space> */
    public array $inviteSpace = [];

    /** @var array<string, Post> */
    public array $openPost = [];

    /** @var array<string, Post> */
    public array $invitePost = [];

    /** @var array<string, Event> */
    public array $event = [];

    /** @var array<string, Event> */
    public array $draftEvent = [];

    /** @var array<string, EventRegistration> */
    public array $registration = [];

    /** @var array<string, Initiative> */
    public array $initiative = [];

    /** @var array<string, VolunteerHour> */
    public array $hours = [];

    /** @var array<string, Project> */
    public array $project = [];

    /** @var array<string, Project> */
    public array $publicProject = [];

    /** @var array<string, Announcement> */
    public array $announcement = [];

    /** @var array<string, TalentProfile> */
    public array $talent = [];

    /** @var array<string, Certificate> */
    public array $certificate = [];

    public NewsPost $publishedNews;

    public NewsPost $draftNews;

    public static function create(): self
    {
        self::modulesOn();

        $world = CurrentInstitution::instance()->runUnrestricted(function (): self {
            $world = new self;
            $world->a = Institution::primary();
            $world->b = Institution::factory()->create();

            foreach (['a' => $world->a, 'b' => $world->b] as $key => $institution) {
                $world->build($key, $institution);
            }

            $world->outsiderA = User::factory()->forInstitution($world->a)->student()->create();
            $world->national = User::factory()->admin()->withTwoFactor()->create();
            $world->mediaCell = User::factory()->forInstitution($world->a)->student()->mediaCell()->create();
            $world->organization = Organization::factory()->create();
            $world->partner = User::factory()->partner($world->organization)->create();

            $world->publishedNews = NewsPost::factory()->create([
                'slug' => 'zaytoun-news',
                'title' => ['ar' => 'موسم '.self::TERM.' N في غرداية', 'fr' => 'Saison des olives N'],
                'excerpt' => ['ar' => 'حملة جني '.self::TERM.' تطوعية N.'],
            ]);
            $world->draftNews = NewsPost::factory()->draft()->create([
                'slug' => 'zaytoun-draft',
                'title' => ['ar' => 'مسودة '.self::TERM.' N'],
                'excerpt' => ['ar' => 'مسودة خبر عن '.self::TERM.' N.'],
            ]);

            return $world;
        });

        app(CommunityAccess::class)->forget();

        return $world;
    }

    /**
     * Turns every Phase 4-8 module on.
     */
    public static function modulesOn(): void
    {
        $features = app(FeatureSettings::class);

        foreach (['community', 'messaging', 'announcements', 'events', 'initiatives', 'projects', 'talents', 'news', 'gamification'] as $feature) {
            $features->{$feature} = true;
        }

        $features->save();
    }

    public static function moduleOff(string $feature): void
    {
        $features = app(FeatureSettings::class);
        $features->{$feature} = false;
        $features->save();
    }

    /**
     * Signs the member in and makes the panel current, as a request to that panel would.
     */
    public static function actingInPanel(User $user, string $panelId): User
    {
        actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel($panelId));
        CurrentInstitution::instance()->resolveFor($user, null);

        return $user;
    }

    /**
     * Every member of the fixture, keyed by a label.
     *
     * @return array<string, User>
     */
    public function everyone(): array
    {
        $users = [
            'national' => $this->national,
            'mediaCell' => $this->mediaCell,
            'partner' => $this->partner,
            'outsiderA' => $this->outsiderA,
        ];

        foreach (['a', 'b'] as $key) {
            foreach (['admin', 'teacher', 'member'] as $role) {
                $users[$role.'.'.$key] = $this->{$role}[$key];
            }
        }

        return $users;
    }

    private function build(string $key, Institution $institution): void
    {
        $marker = strtoupper($key);
        $term = self::TERM.' '.$marker;
        $users = User::factory()->forInstitution($institution);

        $this->admin[$key] = $users->institutionAdmin()->withTwoFactor()->create();
        $this->teacher[$key] = $users->teacher()->create();
        $this->member[$key] = $users->student()->create();
        $other = $users->student()->create();

        $spaces = Space::factory()->forInstitution($institution)->ownedBy($this->teacher[$key]);
        $this->openSpace[$key] = $spaces->open()->create(['name' => 'نادي '.$term, 'description' => 'فضاء مفتوح عن '.$term]);
        $this->inviteSpace[$key] = $spaces->invite()->create(['name' => 'فضاء خاص '.$term, 'description' => 'فضاء بدعوة عن '.$term]);

        foreach ([$this->openSpace[$key], $this->inviteSpace[$key]] as $space) {
            SpaceMember::factory()->create(['space_id' => $space->id, 'user_id' => $this->member[$key]->id]);
        }

        $this->openPost[$key] = Post::factory()->create([
            'space_id' => $this->openSpace[$key]->id,
            'user_id' => $this->member[$key]->id,
            'title' => 'منشور مفتوح '.$term,
            'body' => '<p>نقاش حول '.$term.' في الفضاء المفتوح.</p>',
        ]);
        $this->invitePost[$key] = Post::factory()->create([
            'space_id' => $this->inviteSpace[$key]->id,
            'user_id' => $this->member[$key]->id,
            'title' => 'منشور خاص '.$term,
            'body' => '<p>نقاش حول '.$term.' في الفضاء الخاص.</p>',
        ]);

        $events = Event::factory()->forInstitution($institution)->organisedBy($this->teacher[$key]);
        $this->event[$key] = $events->published()->create([
            'title' => 'يوم '.$term,
            'description' => '<p>فعالية لغرس '.$term.'.</p>',
            'location' => 'بستان '.$term,
        ]);
        $this->draftEvent[$key] = $events->create(['title' => 'مسودة فعالية '.$term, 'description' => '<p>'.$term.'</p>']);
        $this->registration[$key] = EventRegistration::factory()->checkedIn()->create([
            'event_id' => $this->event[$key]->getKey(),
            'user_id' => $this->member[$key]->getKey(),
        ]);

        $this->initiative[$key] = Initiative::factory()->forInstitution($institution)->supervisedBy($this->teacher[$key])->open()->create([
            'title' => 'مبادرة جني '.$term,
            'description' => '<p>جني '.$term.' مع الجمعيات.</p>',
        ]);
        InitiativeVolunteer::factory()->create([
            'initiative_id' => $this->initiative[$key]->getKey(),
            'user_id' => $this->member[$key]->getKey(),
        ]);
        $this->hours[$key] = VolunteerHour::factory()->approved()->create([
            'institution_id' => $institution->getKey(),
            'initiative_id' => $this->initiative[$key]->getKey(),
            'user_id' => $this->member[$key]->getKey(),
            'reviewed_by' => $this->teacher[$key]->getKey(),
        ]);

        $projects = Project::factory()->forInstitution($institution);
        $this->project[$key] = $projects->withTeam($this->member[$key])->accepted()->create([
            'title' => 'مشروع '.$term,
            'summary' => 'تثمين '.$term.' المنطقة.',
        ]);
        $this->publicProject[$key] = $projects->withTeam($other)->accepted()->public()->create([
            'title' => 'مشروع معروض '.$term,
            'summary' => 'عرض '.$term.' للجميع.',
        ]);

        $this->announcement[$key] = Announcement::factory()->forInstitution($institution)->create([
            'title' => 'إعلان '.$term,
            'body' => '<p>موعد حملة '.$term.'.</p>',
        ]);

        $this->talent[$key] = TalentProfile::factory()->forUser($this->member[$key])->create([
            'headline' => 'مصمم '.$term,
            'bio' => 'مهتم بزراعة '.$term.' والعمل التطوعي.',
        ]);

        $this->certificate[$key] = Certificate::factory()->forUser($this->member[$key])->create();
    }
}
