<?php

namespace App\Filament\Shared\Pages\Projects;

use App\Enums\ReviewRecommendation;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Policies\ProjectPolicy;
use App\Settings\ProjectSettings;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ReviewService;
use App\Support\Projects\RubricScorer;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One assigned SRFP review (Phase 7 contract §8.1, ADR P7-E): the project read-only with its attachments, and the
 * rubric form — one 1–5 row per active criterion with its help text, recommendation, public and private comments —
 * with "save draft", "submit" and the live weighted total, in the teacher panel. Bound by UUID, 404 unless the teacher
 * can view the review; every request re-resolves it and ReviewService authorises again.
 *
 * @property-read Schema $form
 */
class ReviewProject extends Page
{
    use CampusPage;

    protected static ?string $slug = 'project-reviews/{review}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.projects.review-project';

    #[Locked]
    public string $reviewUuid = '';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    private ?ProjectReview $resolvedReview = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('teacher')
            && CampusParticipation::isTeacherParticipant($user, ProjectPolicy::FEATURE);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'project-reviews.review';
    }

    public function mount(ProjectReview $review): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $review), 404);

        $this->reviewUuid = $review->uuid;
        $this->resolvedReview = $review;
        $this->fillForm();
    }

    public function getTitle(): string
    {
        return __('navigation.pages.review_project');
    }

    public function getReview(): ProjectReview
    {
        if ($this->resolvedReview === null) {
            $review = ProjectReview::query()->where('uuid', $this->reviewUuid)->first();
            abort_unless($review !== null && $this->getMember()->can('view', $review), 404);
            $this->resolvedReview = $review;
        }

        return $this->resolvedReview;
    }

    public function getProject(): Project
    {
        $project = $this->getReview()->project;
        abort_if($project === null, 404);

        return $project;
    }

    public function canScore(): bool
    {
        $review = $this->getReview();

        return ! $review->isSubmitted() && $this->getMember()->can('update', $review);
    }

    public function form(Schema $schema): Schema
    {
        $rows = [];

        foreach (app(RubricScorer::class)->activeCriteria() as $criterion) {
            $rows[] = ToggleButtons::make('scores.'.$criterion->value)
                ->label($criterion->getLabel())
                ->helperText($criterion->description())
                ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                ->inline()
                ->live();
        }

        return $schema
            ->statePath('data')
            ->disabled(fn (): bool => ! $this->canScore())
            ->components([
                Section::make(__('projects.review.rubric'))
                    ->description(__('projects.review.rubric_help'))
                    ->schema($rows),
                Section::make(__('projects.review.opinion'))
                    ->schema([
                        ToggleButtons::make('recommendation')
                            ->label(__('models.attributes.recommendation'))
                            ->options(ReviewRecommendation::class)
                            ->inline(),
                        Textarea::make('public_comment')
                            ->label(__('models.attributes.public_comment'))
                            ->helperText(__('projects.review.public_comment_help'))
                            ->rows(4)
                            ->maxLength((int) config('asr.projects.text_max', 5000)),
                        Textarea::make('private_comment')
                            ->label(__('models.attributes.private_comment'))
                            ->helperText(__('projects.review.private_comment_help'))
                            ->rows(3)
                            ->maxLength((int) config('asr.projects.text_max', 5000)),
                    ]),
            ]);
    }

    /**
     * The weighted total of the scores on screen, or null until every active criterion is scored.
     */
    public function liveTotal(): ?float
    {
        $scores = array_filter((array) data_get($this->data, 'scores', []), fn (mixed $score): bool => filled($score));

        try {
            return app(RubricScorer::class)->projectTotal($scores);
        } catch (ProjectsException) {
            return null;
        }
    }

    /**
     * @return array<string, int>
     */
    public function weights(): array
    {
        return ProjectSettings::rubricWeights();
    }

    /**
     * @return Collection<int, Media>
     */
    public function attachments(): Collection
    {
        $project = $this->getProject();

        return Media::query()
            ->where('model_type', $project->getMorphClass())
            ->where('model_id', $project->getKey())
            ->where('collection_name', Project::ATTACHMENTS_COLLECTION)
            ->orderBy('order_column')
            ->get();
    }

    public function saveDraft(): void
    {
        $this->store(false);
    }

    public function submitAction(): Action
    {
        return Action::make('submit')
            ->label(__('projects.review.submit'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (): bool => $this->canScore())
            ->requiresConfirmation()
            ->modalDescription(__('projects.review.submit_description'))
            ->action(fn () => $this->store(true));
    }

    private function store(bool $submit): void
    {
        $this->resolvedReview = null;
        $state = $this->form->getState();
        $recommendation = $state['recommendation'] ?? null;

        if (! $recommendation instanceof ReviewRecommendation) {
            $recommendation = is_string($recommendation) ? ReviewRecommendation::tryFrom($recommendation) : null;
        }

        $scores = array_filter((array) ($state['scores'] ?? []), fn (mixed $score): bool => filled($score));

        try {
            app(ReviewService::class)->save(
                $this->getMember(),
                $this->getReview(),
                $scores,
                $recommendation,
                $state['public_comment'] ?? null,
                $state['private_comment'] ?? null,
                $submit,
            );
        } catch (ProjectsException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        $this->resolvedReview = null;
        $this->fillForm();
        Notification::make()->success()->title(__($submit ? 'projects.toasts.review_submitted' : 'projects.toasts.review_saved'))->send();
    }

    private function fillForm(): void
    {
        $review = $this->getReview();

        $this->form->fill([
            'scores' => $review->scores ?? [],
            'recommendation' => $review->recommendation?->value,
            'public_comment' => $review->public_comment,
            'private_comment' => $review->private_comment,
        ]);
    }
}
