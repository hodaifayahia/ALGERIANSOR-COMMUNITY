<?php

use App\Models\Announcement;
use App\Models\Message;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\Project;
use App\Models\TalentProfile;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Isolation of the private file routes (Phase 9 contract §7.3): a file of institution A is answered 404 to the members
 * and the institution administrator of B, while an allowed member of A downloads it.
 */

function isolationPdf(string $name = 'evidence.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
}

/**
 * Asserts that the allowed members download the file and that every member of B is answered 404.
 *
 * @param  list<User>  $allowed
 * @param  list<User>  $hidden
 */
function assertPrivateFileIsolated(string $url, array $allowed, array $hidden): void
{
    foreach ($allowed as $user) {
        actingAs($user);
        get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    foreach ($hidden as $user) {
        actingAs($user);
        get($url)->assertNotFound();
    }
}

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();

    $this->world = QualityWorld::create();

    $features = app(FeatureSettings::class);
    $features->incubator = true;
    $features->save();
});

it('hides a message attachment of A from B', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $conversation = app(ConversationService::class)->startDirect($world->member['a'], $world->teacher['a']);
    $message = app(MessageService::class)->send($world->member['a'], $conversation, null, [isolationPdf()]);
    $url = route('messaging.files.show', $message->getFirstMedia(Message::ATTACHMENTS_COLLECTION)->uuid);

    assertPrivateFileIsolated(
        $url,
        [$world->member['a'], $world->teacher['a']],
        [$world->member['b'], $world->teacher['b'], $world->admin['b']],
    );
});

it('hides an announcement attachment of A from B', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $media = CurrentInstitution::instance()->runUnrestricted(fn (): Media => $world->announcement['a']
        ->addMedia(isolationPdf('guide.pdf'))
        ->toMediaCollection(Announcement::ATTACHMENTS_COLLECTION));

    assertPrivateFileIsolated(
        route('announcements.files.show', $media->uuid),
        [$world->member['a'], $world->admin['a']],
        [$world->member['b'], $world->teacher['b'], $world->admin['b']],
    );
});

it('hides a project attachment of A from B', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $media = CurrentInstitution::instance()->runUnrestricted(fn (): Media => $world->project['a']
        ->addMedia(isolationPdf('plan.pdf'))
        ->toMediaCollection(Project::ATTACHMENTS_COLLECTION));

    assertPrivateFileIsolated(
        route('projects.files.show', $media->uuid),
        [$world->member['a'], $world->admin['a']],
        [$world->member['b'], $world->teacher['b'], $world->admin['b']],
    );
});

it('hides an incubator evidence file of A from B', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $media = CurrentInstitution::instance()->runUnrestricted(function () use ($world): Media {
        $journey = MfiJourney::factory()->forStudent($world->member['a'])->create();

        return MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id])
            ->addMedia(isolationPdf())
            ->toMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION);
    });

    assertPrivateFileIsolated(
        route('incubator.files.show', $media->uuid),
        [$world->member['a'], $world->admin['a']],
        [$world->member['b'], $world->teacher['b'], $world->admin['b']],
    );
});

it('hides a talent portfolio file of A from B', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $media = CurrentInstitution::instance()->runUnrestricted(fn (): Media => $world->talent['a']
        ->addMedia(isolationPdf('cv.pdf'))
        ->toMediaCollection(TalentProfile::PORTFOLIO_COLLECTION));

    assertPrivateFileIsolated(
        route('talents.files.show', $media->uuid),
        [$world->member['a'], $world->teacher['a']],
        [$world->member['b'], $world->teacher['b'], $world->admin['b']],
    );
});
