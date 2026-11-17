<?php

namespace App\Filament\Shared\Pages\Incubator;

use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Filament\Shared\Pages\Incubator\Concerns\RunsIncubatorWrites;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Policies\MfiJourneyPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Incubator\JourneyService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

/**
 * One mentee's MFI journey (Phase 7 contract §8.1): latest canvas and its versions, stage submissions with approve /
 * return, the feedback composer and "stop mentoring", in the teacher panel. Bound by UUID through the scoped query,
 * 404 unless the teacher mentors it; every request re-resolves it and every write authorises again in the service.
 */
class MenteeJourney extends Page
{
    use CampusPage;
    use RunsIncubatorWrites;

    protected static ?string $slug = 'mentees/{journey}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.incubator.mentee-journey';

    #[Locked]
    public string $journeyUuid = '';

    private ?MfiJourney $resolvedJourney = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('teacher')
            && CampusParticipation::isTeacherParticipant($user, MfiJourneyPolicy::FEATURE);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'mentees.journey';
    }

    public function mount(MfiJourney $journey): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('mentor', $journey), 404);

        $this->journeyUuid = $journey->uuid;
        $this->resolvedJourney = $journey;
    }

    public function getTitle(): string
    {
        return $this->getJourney()->venture_name ?? __('navigation.pages.mentee_journey');
    }

    public function getJourney(): MfiJourney
    {
        if ($this->resolvedJourney === null) {
            $journey = MfiJourney::query()->where('uuid', $this->journeyUuid)->first();
            abort_unless($journey !== null && $this->getMember()->can('mentor', $journey), 404);
            $this->resolvedJourney = $journey;
        }

        return $this->resolvedJourney;
    }

    /**
     * @return Collection<int, MfiStageSubmission>
     */
    public function submissions(): Collection
    {
        return $this->getJourney()->submissions()->with('media')->limit(20)->get();
    }

    protected function forgetResolved(): void
    {
        $this->resolvedJourney = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('postFeedback')
                ->label(__('incubator.actions.post_feedback'))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->schema([
                    Textarea::make('body')
                        ->label(__('incubator.fields.feedback'))
                        ->required()
                        ->rows(5)
                        ->maxLength((int) config('asr.incubator.feedback_max', 2000)),
                    Checkbox::make('about_canvas')
                        ->label(__('incubator.fields.about_canvas'))
                        ->visible(fn (): bool => $this->getJourney()->latestCanvas !== null),
                ])
                ->action(fn (array $data): bool => $this->attempt(
                    function () use ($data): void {
                        $journey = $this->freshJourney();
                        $canvas = ($data['about_canvas'] ?? false) ? $journey->latestCanvas : null;

                        app(JourneyService::class)->postFeedback($this->getMember(), $journey, (string) ($data['body'] ?? ''), $canvas);
                    },
                    'incubator.toasts.feedback_posted',
                )),
            $this->canvasHistoryAction(fn (): MfiJourney => $this->getJourney()),
            Action::make('stopMentoring')
                ->label(__('incubator.actions.stop_mentoring'))
                ->icon(Heroicon::OutlinedUserMinus)
                ->color('danger')
                ->visible(fn (): bool => $this->getJourney()->isMentoredBy($this->getMember()))
                ->requiresConfirmation()
                ->modalDescription(__('incubator.actions.stop_mentoring_description'))
                ->action(function (): void {
                    if ($this->attempt(
                        function (): void {
                            app(JourneyService::class)->dropMentee($this->getMember(), $this->freshJourney());
                        },
                        'incubator.toasts.mentoring_stopped',
                    )) {
                        $this->redirect(Mentees::getUrl());
                    }
                }),
        ];
    }

    public function approveStageAction(): Action
    {
        return Action::make('approveStage')
            ->label(__('incubator.actions.approve'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->size('sm')
            ->requiresConfirmation()
            ->modalDescription(__('incubator.actions.approve_description'))
            ->schema([
                Textarea::make('review_note')
                    ->label(__('incubator.fields.review_note'))
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(fn (array $data, array $arguments): bool => $this->review($arguments, true, $data['review_note'] ?? null));
    }

    public function returnStageAction(): Action
    {
        return Action::make('returnStage')
            ->label(__('incubator.actions.return'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->size('sm')
            ->schema([
                Textarea::make('review_note')
                    ->label(__('incubator.fields.review_note'))
                    ->required()
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(fn (array $data, array $arguments): bool => $this->review($arguments, false, $data['review_note'] ?? null));
    }

    /**
     * The submission argument is never trusted: it is re-resolved within this journey and the service authorises.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function review(array $arguments, bool $approve, mixed $note): bool
    {
        $submission = MfiStageSubmission::query()
            ->where('uuid', (string) ($arguments['submission'] ?? ''))
            ->where('mfi_journey_id', $this->getJourney()->getKey())
            ->first();

        if ($submission === null) {
            $this->refuse(__('incubator.errors.not_allowed'));

            return false;
        }

        return $this->attempt(
            function () use ($submission, $approve, $note): void {
                app(JourneyService::class)->reviewStage($this->getMember(), $submission, $approve, is_string($note) ? $note : null);
            },
            $approve ? 'incubator.toasts.stage_approved' : 'incubator.toasts.stage_returned',
        );
    }

    private function freshJourney(): MfiJourney
    {
        $this->resolvedJourney = null;

        return $this->getJourney();
    }
}
