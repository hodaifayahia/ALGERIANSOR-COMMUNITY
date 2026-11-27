<?php

use App\Enums\MfiStage;
use App\Enums\StageSubmissionStatus;
use App\Filament\Shared\Pages\Incubator\MenteeJourney;
use App\Filament\Shared\Pages\Incubator\MyJourney;
use App\Models\MfiStageSubmission;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\StageReviewed;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * Incubator member actions not covered elsewhere (Phase 7 contract §8.1): the student edits the details of their
 * journey and chooses (or drops) a mentor on MyJourney; the mentor returns a stage submission with a note on
 * MenteeJourney. Writes go through JourneyService.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
});

describe('MyJourney', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->world->lead['a']);
        Filament::setCurrentPanel('student');
    });

    it('edits the details of the journey', function (): void {
        $world = $this->world;

        Livewire::test(MyJourney::class)
            ->assertActionVisible('editDetails')
            ->callAction('editDetails', [
                'venture_name' => 'سلال الواحة الذهبية',
                'tagline' => 'منتجات من سعف النخيل',
                'is_social_enterprise' => true,
                'project_id' => $world->draft['a']->id,
                'is_public' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified(__('incubator.toasts.details_saved'))
            ->assertSee('سلال الواحة الذهبية');

        expect($world->journey['a']->refresh())
            ->venture_name->toBe('سلال الواحة الذهبية')
            ->tagline->toBe('منتجات من سعف النخيل')
            ->is_social_enterprise->toBeTrue()
            ->project_id->toBe($world->draft['a']->id)
            ->is_public->toBeTrue();
    });

    it('refuses to link a project the student is not part of', function (): void {
        $world = $this->world;
        $projectId = $world->journey['a']->project_id;

        Livewire::test(MyJourney::class)
            ->callAction('editDetails', ['venture_name' => 'مشروع', 'project_id' => $world->showcased['a']->id])
            ->assertHasActionErrors(['project_id']);

        expect($world->journey['a']->refresh()->project_id)->toBe($projectId);
    });

    it('requires a venture name', function (): void {
        $name = $this->world->journey['a']->venture_name;

        Livewire::test(MyJourney::class)
            ->callAction('editDetails', ['venture_name' => ''])
            ->assertHasActionErrors(['venture_name' => 'required']);

        expect($this->world->journey['a']->refresh()->venture_name)->toBe($name);
    });

    it('chooses a mentor of the institution and tells them', function (): void {
        $world = $this->world;

        Livewire::test(MyJourney::class)
            ->assertActionVisible('chooseMentor')
            ->callAction('chooseMentor', ['mentor_id' => $world->reviewer['a']->id])
            ->assertHasNoActionErrors()
            ->assertNotified(__('incubator.toasts.mentor_saved'));

        expect($world->journey['a']->refresh()->mentor_id)->toBe($world->reviewer['a']->id);

        Notification::assertSentTo($world->reviewer['a'], MentorChosen::class);
    });

    it('drops the mentor without notifying anyone', function (): void {
        $world = $this->world;

        Livewire::test(MyJourney::class)
            ->callAction('chooseMentor', ['mentor_id' => null])
            ->assertHasNoActionErrors()
            ->assertNotified(__('incubator.toasts.mentor_saved'));

        expect($world->journey['a']->refresh()->mentor_id)->toBeNull();

        Notification::assertNothingSent();
    });

    it('refuses a mentor from another institution', function (): void {
        $world = $this->world;

        Livewire::test(MyJourney::class)
            ->callAction('chooseMentor', ['mentor_id' => $world->mentor['b']->id])
            ->assertHasActionErrors(['mentor_id']);

        expect($world->journey['a']->refresh()->mentor_id)->toBe($world->mentor['a']->id);

        Notification::assertNotSentTo($world->mentor['b'], MentorChosen::class);
    });

    it('offers neither action to a student without a journey', function (): void {
        $this->actingAs($this->world->member['a']);

        Livewire::test(MyJourney::class)
            ->assertActionHidden('editDetails')
            ->assertActionHidden('chooseMentor')
            ->assertActionVisible('start');
    });
});

describe('MenteeJourney', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->world->mentor['a']);
        Filament::setCurrentPanel('teacher');
    });

    it('returns a stage submission with a note and tells the student', function (): void {
        $world = $this->world;
        $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);

        Livewire::test(MenteeJourney::class, ['journey' => $world->journey['a']])
            ->callAction('returnStage', ['review_note' => 'حددوا شريحة الزبائن بدقة.'], ['submission' => $submission->uuid])
            ->assertHasNoActionErrors()
            ->assertNotified(__('incubator.toasts.stage_returned'));

        expect($submission->refresh())
            ->status->toBe(StageSubmissionStatus::Returned)
            ->review_note->toBe('حددوا شريحة الزبائن بدقة.')
            ->reviewed_by->toBe($world->mentor['a']->id)
            ->and($world->journey['a']->refresh()->stage)->toBe(MfiStage::Idea);

        Notification::assertSentTo($world->lead['a'], StageReviewed::class);
    });

    it('requires a note to return a submission', function (): void {
        $world = $this->world;
        $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);

        Livewire::test(MenteeJourney::class, ['journey' => $world->journey['a']])
            ->callAction('returnStage', ['review_note' => ''], ['submission' => $submission->uuid])
            ->assertHasActionErrors(['review_note' => 'required']);

        expect($submission->refresh()->status)->toBe(StageSubmissionStatus::Pending);
        Notification::assertNothingSent();
    });

    it('ignores a submission of another journey passed as argument', function (): void {
        $world = $this->world;
        $foreign = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['b']->id, 'stage' => MfiStage::Idea]);

        Livewire::test(MenteeJourney::class, ['journey' => $world->journey['a']])
            ->callAction('returnStage', ['review_note' => 'محاولة'], ['submission' => $foreign->uuid])
            ->assertNotified(__('incubator.errors.not_allowed'));

        expect(MfiStageSubmission::withoutGlobalScopes()->find($foreign->id)?->status)->toBe(StageSubmissionStatus::Pending);
    });
});
