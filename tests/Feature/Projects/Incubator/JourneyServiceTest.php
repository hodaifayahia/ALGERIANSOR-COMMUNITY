<?php

use App\Enums\MfiStage;
use App\Enums\NotificationCategory;
use App\Enums\StageSubmissionStatus;
use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\Project;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\MentorFeedbackPosted;
use App\Notifications\Incubator\StageReviewed;
use App\Notifications\Incubator\StageSubmitted;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\JourneyService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * JourneyService (Phase 7 contract §6, §13 p7-mfi): start once, details and the SRFP link, canvas versioning, mentors,
 * stage submissions and reviews, feedback, notifications and the audit of stage reviews.
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
    $this->service = app(JourneyService::class);
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function mfiJourney(ProjectWorld $world, string $student, array $attributes = []): MfiJourney
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): MfiJourney => MfiJourney::factory()
        ->forStudent($world->{$student}['a'])
        ->create($attributes));
}

function mfiFullCanvas(MfiJourney $journey, int $version = 1): LeanCanvas
{
    return LeanCanvas::factory()->forJourney($journey, $version)->create();
}

it('starts one journey per student at the idea stage', function (): void {
    $world = $this->world;

    $journey = $this->service->start($world->outsider['a'], ['venture_name' => 'سلال الواحة', 'tagline' => 'سلال من سعف النخيل']);

    expect($journey->stage)->toBe(MfiStage::Idea)
        ->and($journey->institution_id)->toBe($world->a->id)
        ->and($journey->venture_name)->toBe('سلال الواحة');

    expect(fn () => $this->service->start($world->outsider['a'], ['venture_name' => 'ثانية']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->start($world->reviewer['a'], ['venture_name' => 'أستاذ']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->start($world->member['a'], ['venture_name' => '']))->toThrow(ValidationException::class);
});

it('links only one of the student’s own SRFP projects', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];

    $this->service->updateDetails($world->lead['a'], $journey, ['project_id' => $world->draft['a']->id, 'is_social_enterprise' => true, 'is_public' => true]);

    expect($journey->fresh()->project_id)->toBe($world->draft['a']->id)
        ->and($journey->fresh()->is_social_enterprise)->toBeTrue()
        ->and($journey->fresh()->is_public)->toBeTrue();

    expect(fn () => $this->service->updateDetails($world->lead['a'], $journey, ['project_id' => $world->showcased['a']->id]))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->updateDetails($world->lead['a'], $journey, ['project_id' => $world->draft['b']->id]))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->updateDetails($world->member['a'], $journey, ['venture_name' => 'x']))->toThrow(AuthorizationException::class);
});

it('creates a canvas version only when a block changed', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];
    $latest = $world->canvas['a'];

    $same = $this->service->saveCanvas($world->lead['a'], $journey, $latest->blocks());
    expect($same->is($latest))->toBeTrue()->and($journey->canvases()->count())->toBe(1);

    $next = $this->service->saveCanvas($world->lead['a'], $journey, ['channels' => 'المعارض المحلية']);
    expect($next->version)->toBe(2)
        ->and($next->channels)->toBe('المعارض المحلية')
        ->and($next->problem)->toBe($latest->problem)
        ->and($journey->canvases()->count())->toBe(2);

    expect(fn () => $this->service->saveCanvas($world->lead['a'], $journey, ['problem' => str_repeat('م', 2001)]))->toThrow(ValidationException::class)
        ->and(fn () => $this->service->saveCanvas($world->mentor['a'], $journey, ['problem' => 'x']))->toThrow(AuthorizationException::class);
});

it('lets the student choose an active teacher of the institution and notifies them', function (): void {
    $world = $this->world;
    $journey = mfiJourney($world, 'outsider');

    $this->service->chooseMentor($world->outsider['a'], $journey, $world->reviewer['a']);

    expect($journey->fresh()->mentor_id)->toBe($world->reviewer['a']->id);
    Notification::assertSentTo($world->reviewer['a'], MentorChosen::class, fn (MentorChosen $notification): bool => $notification::category() === NotificationCategory::Projects);

    expect(fn () => $this->service->chooseMentor($world->outsider['a'], $journey, $world->reviewer['b']))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->chooseMentor($world->outsider['a'], $journey, $world->member['a']))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->chooseMentor($world->member['a'], $journey, $world->reviewer['a']))->toThrow(AuthorizationException::class);

    $this->service->chooseMentor($world->outsider['a'], $journey, null);
    expect($journey->fresh()->mentor_id)->toBeNull();
});

it('lets the committee assign a mentor and the mentor drop the mentee', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];

    $this->service->assignMentor($world->admin['a'], $journey, $world->reviewer['a']);
    expect($journey->fresh()->mentor_id)->toBe($world->reviewer['a']->id);
    Notification::assertSentTo($world->reviewer['a'], MentorChosen::class);

    expect(fn () => $this->service->assignMentor($world->admin['b'], $journey, $world->mentor['a']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->assignMentor($world->mentor['a'], $journey, $world->mentor['a']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->dropMentee($world->mentor['a'], $journey->fresh()))->toThrow(IncubatorException::class);

    $this->service->dropMentee($world->reviewer['a'], $journey->fresh());
    expect($journey->fresh()->mentor_id)->toBeNull();
});

it('requires the idea canvas blocks before the idea stage and keeps one pending submission', function (): void {
    $world = $this->world;
    $journey = mfiJourney($world, 'outsider', ['mentor_id' => $world->mentor['a']->id]);

    expect(fn () => $this->service->submitStage($world->outsider['a'], $journey, 'ملاحظات'))->toThrow(IncubatorException::class);

    LeanCanvas::factory()->forJourney($journey)->create(['solution' => null]);
    expect(fn () => $this->service->submitStage($world->outsider['a'], $journey, 'ملاحظات'))->toThrow(IncubatorException::class);

    mfiFullCanvas($journey, 2);
    $submission = $this->service->submitStage($world->outsider['a'], $journey, 'أنهيت نموذج العمل');

    expect($submission->status)->toBe(StageSubmissionStatus::Pending)->and($submission->stage)->toBe(MfiStage::Idea);
    Notification::assertSentTo($world->mentor['a'], StageSubmitted::class);

    expect(fn () => $this->service->submitStage($world->outsider['a'], $journey->fresh(), 'مرة ثانية'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->submitStage($world->outsider['a'], $journey->fresh(), ''))->toThrow(AuthorizationException::class);
});

it('sends the submission to the committee when the journey has no mentor', function (): void {
    $world = $this->world;
    $journey = mfiJourney($world, 'outsider', ['stage' => MfiStage::Validation]);

    $this->service->submitStage($world->outsider['a'], $journey, 'نتائج المقابلات');

    Notification::assertSentTo($world->admin['a'], StageSubmitted::class);
    Notification::assertNotSentTo([$world->admin['b'], $world->mentor['a']], StageSubmitted::class);
});

it('accepts allowed evidence files only', function (): void {
    $world = $this->world;
    $journey = mfiJourney($world, 'outsider', ['stage' => MfiStage::Validation]);

    expect(fn () => $this->service->submitStage($world->outsider['a'], $journey, 'ملف', [UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload')]))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->submitStage($world->outsider['a'], $journey, 'ملف', [UploadedFile::fake()->create('big.pdf', 20000, 'application/pdf')]))->toThrow(IncubatorException::class)
        ->and(fn () => $this->service->submitStage($world->outsider['a'], $journey, 'ملف', array_fill(0, 4, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))))->toThrow(IncubatorException::class);

    $submission = $this->service->submitStage($world->outsider['a'], $journey, 'ملف', [UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")]);

    $media = $submission->getFirstMedia(MfiStageSubmission::EVIDENCE_COLLECTION);
    expect($media)->not->toBeNull()->and($media->disk)->toBe('local');
});

it('approves a stage to the next one, returns with a note and launches at the last stage', function (): void {
    $world = $this->world;
    $journey = mfiJourney($world, 'outsider', ['stage' => MfiStage::Validation, 'mentor_id' => $world->mentor['a']->id]);
    $submission = $this->service->submitStage($world->outsider['a'], $journey, 'نتائج المقابلات');

    expect(fn () => $this->service->reviewStage($world->mentor['a'], $submission, false, ''))->toThrow(ValidationException::class)
        ->and(fn () => $this->service->reviewStage($world->reviewer['a'], $submission, true, null))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->reviewStage($world->outsider['a'], $submission, true, null))->toThrow(AuthorizationException::class);

    $this->service->reviewStage($world->mentor['a'], $submission, false, 'أضف مقابلات أخرى');
    expect($submission->fresh()->status)->toBe(StageSubmissionStatus::Returned)
        ->and($journey->fresh()->stage)->toBe(MfiStage::Validation);
    Notification::assertSentTo($world->outsider['a'], StageReviewed::class);

    $again = $this->service->submitStage($world->outsider['a'], $journey->fresh(), 'أضفت عشر مقابلات');
    $this->service->reviewStage($world->admin['a'], $again, true, null);
    expect($journey->fresh()->stage)->toBe(MfiStage::Prototype)
        ->and(fn () => $this->service->reviewStage($world->mentor['a'], $again->fresh(), true, null))->toThrow(IncubatorException::class);

    expect(Activity::query()->where('subject_type', $journey->getMorphClass())->where('subject_id', $journey->id)->pluck('event')->all())
        ->toContain(JourneyService::EVENT_RETURNED, JourneyService::EVENT_APPROVED);

    $journey->update(['stage' => MfiStage::Launch]);
    $last = $this->service->submitStage($world->outsider['a'], $journey->fresh(), 'أطلقنا المشروع');
    $this->service->reviewStage($world->mentor['a'], $last, true, 'مبروك');

    expect($journey->fresh()->isLaunched())->toBeTrue()
        ->and($journey->fresh()->stage)->toBe(MfiStage::Launch)
        ->and(fn () => $this->service->submitStage($world->outsider['a'], $journey->fresh(), 'بعد الإطلاق'))->toThrow(AuthorizationException::class);
});

it('lets the mentor and the committee post feedback, rate limited', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];

    $feedback = $this->service->postFeedback($world->mentor['a'], $journey, 'حدّد شريحة الزبائن', $world->canvas['a']);
    expect($feedback->lean_canvas_id)->toBe($world->canvas['a']->id);
    Notification::assertSentTo($world->lead['a'], MentorFeedbackPosted::class);

    $this->service->postFeedback($world->admin['a'], $journey, 'ملاحظة اللجنة');

    expect(fn () => $this->service->postFeedback($world->lead['a'], $journey, 'أنا'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->postFeedback($world->reviewer['a'], $journey, 'غريب'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->postFeedback($world->mentor['a'], $journey, 'نسخة أخرى', $world->canvas['b']))->toThrow(IncubatorException::class);

    config(['asr.incubator.limits.feedback_per_hour' => 1]);
    RateLimiter::clear('incubator:feedback:'.$world->mentor['a']->id);
    $this->service->postFeedback($world->mentor['a'], $journey, 'الأولى');

    expect(fn () => $this->service->postFeedback($world->mentor['a'], $journey, 'الثانية'))->toThrow(IncubatorException::class);
});

it('lists a teacher’s mentees in their institution only', function (): void {
    $world = $this->world;

    expect($this->service->menteesOf($world->mentor['a'])->pluck('id')->all())->toBe([$world->journey['a']->id])
        ->and($this->service->menteesOf($world->reviewer['a'])->count())->toBe(0);
});

it('keeps journeys of another institution out of reach', function (): void {
    $world = $this->world;

    expect(fn () => $this->service->updateDetails($world->lead['a'], $world->journey['b'], ['venture_name' => 'x']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->postFeedback($world->mentor['a'], $world->journey['b'], 'x'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->assignMentor($world->admin['a'], $world->journey['b'], null))->toThrow(AuthorizationException::class);

    expect(Project::withoutGlobalScopes()->count())->toBeGreaterThan(0);
});
