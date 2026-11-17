<?php

use App\Enums\MfiStage;
use App\Enums\PitchDayStatus;
use App\Enums\StageSubmissionStatus;
use App\Filament\Admin\Resources\MfiJourneys\Pages\ListMfiJourneys;
use App\Filament\Admin\Resources\MfiJourneys\Pages\ViewMfiJourney;
use App\Filament\Admin\Resources\MfiJourneys\RelationManagers\FeedbackRelationManager;
use App\Filament\Admin\Resources\MfiJourneys\RelationManagers\SubmissionsRelationManager;
use App\Filament\Admin\Resources\PitchDays\Pages\CreatePitchDay;
use App\Filament\Admin\Resources\PitchDays\Pages\ViewPitchDay;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\EntriesRelationManager;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\JurorsRelationManager;
use App\Filament\Shared\Pages\Incubator\MenteeJourney;
use App\Filament\Shared\Pages\Incubator\Mentees;
use App\Filament\Shared\Pages\Incubator\MyJourney;
use App\Filament\Shared\Pages\Incubator\PitchJury;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchScore;
use App\Settings\FeatureSettings;
use App\Support\Incubator\JourneyService;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Incubator pages and admin resources (Phase 7 contract §8.1-§8.3, §13 p7-mfi): MyJourney, Mentees, MenteeJourney,
 * PitchJury, MfiJourneyResource, PitchDayResource and the private evidence route.
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
    Notification::fake();
});

function pdfEvidence(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('evidence.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
}

it('lets a student start a journey and save the canvas from MyJourney', function (): void {
    $world = $this->world;
    actingAs($world->outsider['a']);
    Filament::setCurrentPanel('student');

    Livewire::test(MyJourney::class)
        ->assertSee(__('incubator.empty_journey.heading'))
        ->callAction('start', ['venture_name' => 'سلال الواحة', 'tagline' => 'سعف النخيل', 'is_public' => true])
        ->assertHasNoActionErrors()
        ->assertSee('سلال الواحة')
        ->callAction('editCanvas', ['problem' => 'مشكلة', 'solution' => 'حل', 'unique_value_proposition' => 'قيمة'])
        ->assertHasNoActionErrors()
        ->callAction('submitStage', ['notes' => 'أنهيت نموذج العمل'])
        ->assertHasNoActionErrors()
        ->assertSee(__('incubator.pending_notice', ['stage' => MfiStage::Idea->getLabel()]));

    $journey = MfiJourney::query()->where('user_id', $world->outsider['a']->id)->sole();
    expect($journey->is_public)->toBeTrue()
        ->and($journey->latestCanvas?->version)->toBe(1)
        ->and($journey->submissions()->count())->toBe(1);
});

it('shows the mentor’s feedback and returned notes on MyJourney', function (): void {
    $world = $this->world;
    app(JourneyService::class)->postFeedback($world->mentor['a'], $world->journey['a'], 'حدّد شريحة الزبائن');
    MfiStageSubmission::factory()->returned()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea, 'review_note' => 'أكمل الحل']);

    actingAs($world->lead['a']);
    get(MyJourney::getUrl(panel: 'student'))
        ->assertOk()
        ->assertSee('حدّد شريحة الزبائن')
        ->assertSee('أكمل الحل')
        ->assertSee(__('incubator.canvas.version', ['version' => 1]));
});

it('lists mentees with a pending badge and lets the mentor review and give feedback', function (): void {
    $world = $this->world;
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);

    actingAs($world->mentor['a']);
    Filament::setCurrentPanel('teacher');

    expect(Mentees::getNavigationBadge())->toBe('1');
    Livewire::test(Mentees::class)->assertCanSeeTableRecords([$world->journey['a']]);

    Livewire::test(MenteeJourney::class, ['journey' => $world->journey['a']])
        ->callAction('approveStage', ['review_note' => 'ممتاز'], ['submission' => $submission->uuid])
        ->assertHasNoActionErrors()
        ->callAction('postFeedback', ['body' => 'واصل', 'about_canvas' => true])
        ->assertHasNoActionErrors();

    expect($submission->fresh()->status)->toBe(StageSubmissionStatus::Approved)
        ->and($world->journey['a']->fresh()->stage)->toBe(MfiStage::Validation)
        ->and($world->journey['a']->feedback()->first()?->lean_canvas_id)->toBe($world->canvas['a']->id);

    get(MenteeJourney::getUrl(['journey' => $world->journey['b']->uuid], panel: 'teacher'))->assertNotFound();

    actingAs($world->reviewer['a']);
    get(MenteeJourney::getUrl(['journey' => $world->journey['a']->uuid], panel: 'teacher'))->assertNotFound();
});

it('lets a mentor stop mentoring', function (): void {
    $world = $this->world;
    actingAs($world->mentor['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(MenteeJourney::class, ['journey' => $world->journey['a']])
        ->callAction('stopMentoring')
        ->assertRedirect(Mentees::getUrl());

    expect($world->journey['a']->fresh()->mentor_id)->toBeNull();
});

it('lets a juror score entries of the selected pitch day', function (): void {
    $world = $this->world;
    actingAs($world->reviewer['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(PitchJury::class)
        ->assertSet('day', $world->pitchDay['a']->uuid)
        ->assertSee($world->journey['a']->venture_name)
        ->callAction('scoreEntry', ['problem' => 5, 'solution' => 4, 'market' => 4, 'team' => 3, 'presentation' => 4, 'comment' => 'عرض مقنع'], ['entry' => $world->entry['a']->uuid])
        ->assertHasNoActionErrors()
        ->assertSee(__('incubator.own_total', ['total' => '80.00']));

    expect(PitchScore::query()->where('juror_id', $world->reviewer['a']->id)->sole()->comment)->toBe('عرض مقنع');

    Livewire::test(PitchJury::class)
        ->set('day', $world->pitchDay['b']->uuid)
        ->callAction('scoreEntry', ['problem' => 5, 'solution' => 5, 'market' => 5, 'team' => 5, 'presentation' => 5], ['entry' => $world->entry['b']->uuid]);

    expect(PitchScore::query()->where('pitch_entry_id', $world->entry['b']->id)->exists())->toBeFalse();
});

it('serves evidence files only to those who can view the journey', function (): void {
    $world = $this->world;
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);
    $media = $submission->addMedia(pdfEvidence())->toMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION);
    $url = route('incubator.files.show', ['media' => $media->uuid]);

    foreach (['lead', 'mentor', 'admin'] as $who) {
        actingAs($world->{$who}['a']);
        get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    foreach ([$world->member['a'], $world->outsider['a'], $world->admin['b'], $world->mentor['b']] as $user) {
        actingAs($user);
        get($url)->assertNotFound();
    }

    actingAs($world->lead['a']);
    get(route('incubator.files.show', ['media' => '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d']))->assertNotFound();
});

it('lists the institution journeys and reviews submissions in MfiJourneyResource', function (): void {
    $world = $this->world;
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);
    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(ListMfiJourneys::class)
        ->assertCanSeeTableRecords([$world->journey['a']])
        ->assertCanNotSeeTableRecords([$world->journey['b']]);

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $world->journey['a'], 'pageClass' => ViewMfiJourney::class])
        ->callTableAction('return', $submission, ['review_note' => 'أضف أدلة'])
        ->assertHasNoTableActionErrors();

    Livewire::test(FeedbackRelationManager::class, ['ownerRecord' => $world->journey['a'], 'pageClass' => ViewMfiJourney::class])
        ->callTableAction('postFeedback', data: ['body' => 'ملاحظة اللجنة'])
        ->assertHasNoTableActionErrors();

    Livewire::test(ViewMfiJourney::class, ['record' => $world->journey['a']->uuid])
        ->callAction('assignMentor', ['mentor_id' => $world->reviewer['a']->id])
        ->assertHasNoActionErrors();

    expect($submission->fresh()->status)->toBe(StageSubmissionStatus::Returned)
        ->and($world->journey['a']->feedback()->count())->toBe(1)
        ->and($world->journey['a']->fresh()->mentor_id)->toBe($world->reviewer['a']->id);
});

it('creates a pitch day, manages its jury and entries, opens and closes it in PitchDayResource', function (): void {
    $world = $this->world;
    $candidate = CurrentInstitution::instance()->runUnrestricted(fn (): MfiJourney => MfiJourney::factory()->forStudent($world->outsider['a'])->atStage(MfiStage::Pitch)->create());
    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(CreatePitchDay::class)
        ->fillForm(['title' => 'يوم العرض التجريبي', 'held_on' => now()->addWeek()->toDateString(), 'winners_count' => 2])
        ->call('create')
        ->assertHasNoFormErrors();

    $day = PitchDay::query()->where('title', 'يوم العرض التجريبي')->sole();
    expect($day->institution_id)->toBe($world->a->id)->and($day->status)->toBe(PitchDayStatus::Draft);

    Livewire::test(JurorsRelationManager::class, ['ownerRecord' => $day, 'pageClass' => ViewPitchDay::class])
        ->callTableAction('addJuror', data: ['user_id' => $world->mentor['a']->id])
        ->assertHasNoTableActionErrors();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $day, 'pageClass' => ViewPitchDay::class])
        ->callTableAction('addEntry', data: ['mfi_journey_id' => $candidate->id])
        ->assertHasNoTableActionErrors();

    Livewire::test(ViewPitchDay::class, ['record' => $day->uuid])->callAction('openScoring');
    expect($day->fresh()->status)->toBe(PitchDayStatus::Scoring);

    Livewire::test(ViewPitchDay::class, ['record' => $day->uuid])->callAction('close');
    expect($day->fresh()->status)->toBe(PitchDayStatus::Closed)
        ->and($day->entries()->sole()->rank)->toBeNull();
});

it('keeps the incubator pages behind the module flag', function (): void {
    $world = $this->world;
    $settings = app(FeatureSettings::class);
    $settings->incubator = false;
    $settings->save();

    actingAs($world->lead['a']);
    get(MyJourney::getUrl(panel: 'student'))->assertForbidden();

    actingAs($world->mentor['a']);
    get(Mentees::getUrl(panel: 'teacher'))->assertForbidden();
});
