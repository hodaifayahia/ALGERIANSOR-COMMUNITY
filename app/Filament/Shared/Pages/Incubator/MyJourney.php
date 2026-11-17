<?php

namespace App\Filament\Shared\Pages\Incubator;

use App\Enums\PitchDayStatus;
use App\Enums\Role;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Filament\Shared\Pages\Incubator\Concerns\RunsIncubatorWrites;
use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchEntry;
use App\Models\Project;
use App\Models\User;
use App\Policies\MfiJourneyPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Incubator\JourneyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

/**
 * My future investment (Phase 7 contract §8.1): the student's MFI journey — start form, stage stepper, details,
 * versioned Lean Canvas (previous versions in a read-only slide-over), stage submission with private evidence, mentor
 * choice, the mentor's feedback (read-only) and pitch results of closed days — in the student panel. Every write
 * re-reads the journey and goes through JourneyService, which authorises again.
 */
class MyJourney extends Page
{
    use CampusPage;
    use RunsIncubatorWrites;

    protected static ?string $slug = 'incubator';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.incubator.my-journey';

    private ?MfiJourney $resolvedJourney = null;

    private bool $journeyResolved = false;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student')
            && CampusParticipation::isParticipant($user, MfiJourneyPolicy::FEATURE)
            && $user->primaryRole() === Role::Student;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_journey');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_journey');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getJourney(): ?MfiJourney
    {
        if (! $this->journeyResolved) {
            $this->resolvedJourney = MfiJourney::query()
                ->where('user_id', $this->getMember()->getKey())
                ->with(['mentor', 'project', 'latestCanvas', 'pendingSubmission'])
                ->first();
            $this->journeyResolved = true;
        }

        return $this->resolvedJourney;
    }

    /**
     * @return Collection<int, MfiStageSubmission>
     */
    public function submissions(): Collection
    {
        $journey = $this->getJourney();

        return $journey === null ? new Collection : $journey->submissions()->with(['media', 'reviewer'])->limit(20)->get();
    }

    /**
     * Entries of the journey in closed pitch days, most recent first.
     *
     * @return Collection<int, PitchEntry>
     */
    public function pitchResults(): Collection
    {
        $journey = $this->getJourney();

        if ($journey === null) {
            return new Collection;
        }

        return PitchEntry::query()
            ->where('mfi_journey_id', $journey->getKey())
            ->whereHas('pitchDay', fn (Builder $query): Builder => $query->where('status', PitchDayStatus::Closed->value))
            ->with('pitchDay')
            ->orderByDesc('id')
            ->get();
    }

    protected function forgetResolved(): void
    {
        $this->journeyResolved = false;
        $this->resolvedJourney = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('start')
                ->label(__('incubator.actions.start'))
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->visible(fn (): bool => $this->getJourney() === null && $this->getMember()->can('create', MfiJourney::class))
                ->modalHeading(__('incubator.actions.start'))
                ->schema(fn (): array => $this->detailsSchema())
                ->action(fn (array $data): bool => $this->attempt(
                    fn (): mixed => app(JourneyService::class)->start($this->getMember(), $data),
                    'incubator.toasts.started',
                )),
            Action::make('editDetails')
                ->label(__('incubator.actions.edit_details'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->visible(fn (): bool => $this->canUpdate())
                ->fillForm(fn (): array => $this->getJourney()?->only(['venture_name', 'tagline', 'is_social_enterprise', 'project_id', 'is_public']) ?? [])
                ->schema(fn (): array => $this->detailsSchema())
                ->action(fn (array $data): bool => $this->attempt(
                    fn (): mixed => app(JourneyService::class)->updateDetails($this->getMember(), $this->freshJourney(), $data),
                    'incubator.toasts.details_saved',
                )),
            $this->editCanvasAction(),
            $this->canvasHistoryAction(fn (): ?MfiJourney => $this->getJourney()),
            Action::make('chooseMentor')
                ->label(__('incubator.actions.choose_mentor'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('gray')
                ->visible(fn (): bool => $this->canUpdate())
                ->fillForm(fn (): array => ['mentor_id' => $this->getJourney()?->mentor_id])
                ->schema(fn (): array => [
                    Select::make('mentor_id')
                        ->label(__('incubator.fields.mentor'))
                        ->helperText(__('incubator.fields.mentor_help'))
                        ->placeholder(__('incubator.fields.no_mentor'))
                        ->searchable()
                        ->options(fn (): array => $this->mentorOptions()),
                ])
                ->action(fn (array $data): bool => $this->attempt(
                    function () use ($data): void {
                        $journey = $this->freshJourney();
                        $teacher = filled($data['mentor_id'] ?? null)
                            ? app(JourneyService::class)->mentorCandidates($journey)->whereKey((int) $data['mentor_id'])->first()
                            : null;

                        if (filled($data['mentor_id'] ?? null) && $teacher === null) {
                            throw JourneyService::refusal('invalid_mentor');
                        }

                        app(JourneyService::class)->chooseMentor($this->getMember(), $journey, $teacher);
                    },
                    'incubator.toasts.mentor_saved',
                )),
            $this->submitStageAction(),
        ];
    }

    public function editCanvasAction(): Action
    {
        return Action::make('editCanvas')
            ->label(__('incubator.actions.edit_canvas'))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->visible(fn (): bool => $this->canUpdate())
            ->modalWidth('7xl')
            ->modalHeading(__('incubator.sections.canvas'))
            ->modalDescription(__('incubator.canvas.versioning_help'))
            ->fillForm(fn (): array => $this->getJourney()?->latestCanvas?->blocks() ?? [])
            ->schema(fn (): array => [
                Grid::make(['default' => 1, 'lg' => 3])->schema(array_map(
                    fn (string $block): Textarea => Textarea::make($block)
                        ->label(__('incubator.canvas.blocks.'.$block))
                        ->helperText(__('incubator.canvas.help.'.$block))
                        ->rows(4)
                        ->maxLength((int) config('asr.incubator.canvas_block_max', 2000)),
                    LeanCanvas::BLOCKS,
                )),
            ])
            ->action(fn (array $data): bool => $this->attempt(
                fn (): LeanCanvas => app(JourneyService::class)->saveCanvas($this->getMember(), $this->freshJourney(), $data),
                fn (mixed $canvas): string => $canvas instanceof LeanCanvas && $canvas->wasRecentlyCreated
                    ? 'incubator.toasts.canvas_saved'
                    : 'incubator.toasts.canvas_unchanged',
            ));
    }

    public function submitStageAction(): Action
    {
        $maxFiles = (int) config('asr.incubator.evidence_max_files', 3);
        $maxKb = (int) config('asr.incubator.evidence_max_kb', 10240);

        return Action::make('submitStage')
            ->label(__('incubator.actions.submit_stage'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('success')
            ->visible(fn (): bool => ($journey = $this->getJourney()) !== null && $this->getMember()->can('submitStage', $journey))
            ->modalHeading(fn (): string => __('incubator.actions.submit_stage_heading', ['stage' => (string) $this->getJourney()?->stage->getLabel()]))
            ->modalDescription(fn (): string => __('incubator.stage_help.'.$this->getJourney()?->stage->value))
            ->schema([
                Textarea::make('notes')
                    ->label(__('incubator.fields.notes'))
                    ->helperText(__('incubator.fields.notes_help'))
                    ->required()
                    ->rows(5)
                    ->maxLength((int) config('asr.incubator.notes_max', 5000)),
                FileUpload::make('files')
                    ->label(__('incubator.fields.evidence'))
                    ->multiple()
                    ->storeFiles(false)
                    ->disk('local')
                    ->visibility('private')
                    ->maxFiles($maxFiles)
                    ->maxSize($maxKb)
                    ->acceptedFileTypes(MfiStageSubmission::evidenceMimeTypes())
                    ->helperText(__('incubator.fields.evidence_help', ['count' => $maxFiles, 'kb' => $maxKb])),
            ])
            ->action(function (array $data): void {
                $files = array_values(array_filter((array) ($data['files'] ?? []), fn (mixed $file): bool => $file instanceof UploadedFile));

                $this->attempt(
                    fn (): mixed => app(JourneyService::class)->submitStage($this->getMember(), $this->freshJourney(), (string) ($data['notes'] ?? ''), $files),
                    'incubator.toasts.stage_submitted',
                );
            });
    }

    /**
     * @return array<int, mixed>
     */
    private function detailsSchema(): array
    {
        return [
            TextInput::make('venture_name')
                ->label(__('incubator.fields.venture_name'))
                ->required()
                ->maxLength(120),
            TextInput::make('tagline')
                ->label(__('incubator.fields.tagline'))
                ->helperText(__('incubator.fields.tagline_help'))
                ->maxLength(255),
            Toggle::make('is_social_enterprise')
                ->label(__('incubator.fields.is_social_enterprise'))
                ->helperText(__('incubator.fields.is_social_enterprise_help')),
            Select::make('project_id')
                ->label(__('incubator.fields.project'))
                ->helperText(__('incubator.fields.project_help'))
                ->placeholder(__('incubator.fields.no_project'))
                ->options(fn (): array => $this->ownProjectOptions()),
            Checkbox::make('is_public')
                ->label(__('incubator.fields.is_public'))
                ->helperText(__('incubator.fields.is_public_help')),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function ownProjectOptions(): array
    {
        return Project::query()
            ->whereHas('members', fn (Builder $query): Builder => $query->where('user_id', $this->getMember()->getKey()))
            ->orderByDesc('id')
            ->limit(50)
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function mentorOptions(): array
    {
        $journey = $this->getJourney();

        if ($journey === null) {
            return [];
        }

        return app(JourneyService::class)->mentorCandidates($journey)
            ->orderBy('users.name')
            ->limit(300)
            ->get()
            ->mapWithKeys(fn (User $teacher): array => [(int) $teacher->getKey() => $teacher->display_name])
            ->all();
    }

    private function canUpdate(): bool
    {
        $journey = $this->getJourney();

        return $journey !== null && $this->getMember()->can('update', $journey);
    }

    private function freshJourney(): MfiJourney
    {
        $this->forgetResolved();
        $journey = $this->getJourney();
        abort_if($journey === null, 404);

        return $journey;
    }
}
