<?php

use App\Enums\MfiStage;
use App\Enums\StageSubmissionStatus;
use App\Filament\Admin\Resources\MfiJourneys\Pages\ViewMfiJourney;
use App\Filament\Admin\Resources\MfiJourneys\RelationManagers\SubmissionsRelationManager;
use App\Models\MfiStageSubmission;
use App\Notifications\Incubator\StageReviewed;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * The committee's submissions relation manager of MfiJourneyResource (Phase 7 contract §8.2): approving a pending stage
 * submission moves the journey to the next stage and tells the student; the details modal shows the notes, the private
 * evidence links and the review. Reviewed submissions can no longer be approved.
 */

beforeEach(function (): void {
    Notification::fake();
    Storage::fake('local');
    $this->world = ProjectWorld::create();
    $this->actingAs($this->world->admin['a']);
    Filament::setCurrentPanel('admin');
});

it('approves a pending submission and moves the journey to the next stage', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id, 'stage' => MfiStage::Idea]);

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $journey, 'pageClass' => ViewMfiJourney::class])
        ->assertActionVisible(TestAction::make('approve')->table($submission))
        ->callAction(TestAction::make('approve')->table($submission), data: ['review_note' => 'نموذج عمل متماسك'])
        ->assertHasNoActionErrors()
        ->assertNotified(__('incubator.toasts.stage_approved'))
        ->assertActionHidden(TestAction::make('approve')->table($submission));

    expect($submission->refresh())
        ->status->toBe(StageSubmissionStatus::Approved)
        ->reviewed_by->toBe($world->admin['a']->id)
        ->review_note->toBe('نموذج عمل متماسك')
        ->reviewed_at->not->toBeNull()
        ->and($journey->refresh()->stage)->toBe(MfiStage::Validation);

    Notification::assertSentTo($world->lead['a'], StageReviewed::class);
});

it('approves without a review note', function (): void {
    $journey = $this->world->journey['a'];
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id, 'stage' => MfiStage::Idea]);

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $journey, 'pageClass' => ViewMfiJourney::class])
        ->callAction(TestAction::make('approve')->table($submission), data: ['review_note' => ''])
        ->assertHasNoActionErrors();

    expect($submission->refresh())
        ->status->toBe(StageSubmissionStatus::Approved)
        ->review_note->toBeNull();
});

it('does not move the journey when the submission is for an earlier stage', function (): void {
    $journey = $this->world->journey['a'];
    $journey->update(['stage' => MfiStage::Validation]);
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id, 'stage' => MfiStage::Idea]);

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $journey, 'pageClass' => ViewMfiJourney::class])
        ->callAction(TestAction::make('approve')->table($submission), data: ['review_note' => null]);

    expect($submission->refresh()->status)->toBe(StageSubmissionStatus::Approved)
        ->and($journey->refresh()->stage)->toBe(MfiStage::Validation);
});

it('shows the notes, the evidence links and the review in the details modal', function (): void {
    $journey = $this->world->journey['a'];
    $submission = MfiStageSubmission::factory()->returned()->create([
        'mfi_journey_id' => $journey->id,
        'stage' => MfiStage::Idea,
        'notes' => 'قابلنا عشرين حرفيًا في القصر القديم.',
        'review_note' => 'أرفقوا محاضر المقابلات.',
    ]);
    $media = $submission
        ->addMedia(UploadedFile::fake()->createWithContent('interviews.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"))
        ->toMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION);

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $journey, 'pageClass' => ViewMfiJourney::class])
        ->assertActionHidden(TestAction::make('approve')->table($submission))
        ->assertActionVisible(TestAction::make('details')->table($submission))
        ->mountAction(TestAction::make('details')->table($submission))
        ->assertMountedActionModalSee([
            'قابلنا عشرين حرفيًا في القصر القديم.',
            'أرفقوا محاضر المقابلات.',
            'interviews.pdf',
        ])
        ->assertMountedActionModalSeeHtml(route('incubator.files.show', ['media' => $media->uuid]));

    expect($submission->refresh()->status)->toBe(StageSubmissionStatus::Returned);
});

it('lets only the administrators of the journey institution approve its submissions', function (): void {
    $world = $this->world;
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['b']->id, 'stage' => MfiStage::Idea]);

    expect($world->admin['a']->can('review', $submission))->toBeFalse();

    $this->actingAs($world->admin['b']);

    expect($world->admin['b']->can('review', $submission->fresh()))->toBeTrue();

    Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $world->journey['b'], 'pageClass' => ViewMfiJourney::class])
        ->callAction(TestAction::make('approve')->table($submission), data: ['review_note' => null])
        ->assertNotified(__('incubator.toasts.stage_approved'));

    expect($submission->refresh()->reviewed_by)->toBe($world->admin['b']->id);
});
