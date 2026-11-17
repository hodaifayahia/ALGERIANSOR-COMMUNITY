<?php

namespace App\Filament\Shared\Pages\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Cause;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Settings\ProjectSettings;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ProjectService;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectWorkflow;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One SRFP project's workspace (Phase 7 contract §8.1): status stepper, the content form (read-only unless the member
 * may update it), team (add / remove / leave), public-page consent (lead), submit / withdraw / start, the decision
 * note, the submitted reviews' recommendation and public comment (reviewers unnamed) and the votes once the window
 * closed, in the student panel. Bound by UUID through the scoped query, 404 unless the student can view it; every
 * request re-resolves it and every action authorises again in the services.
 *
 * @property-read Schema $form
 */
class ProjectWorkspace extends Page
{
    use CampusPage;

    /**
     * The main path shown by the stepper (needs changes and rejected appear as the current step's state).
     */
    public const array STEPS = ['draft', 'submitted', 'under_review', 'accepted', 'in_progress', 'completed'];

    protected static ?string $slug = 'projects/{project}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.projects.project-workspace';

    #[Locked]
    public string $projectUuid = '';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    private ?Project $resolvedProject = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student')
            && CampusParticipation::isParticipant($user, ProjectPolicy::FEATURE);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'projects.workspace';
    }

    public function mount(Project $project): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $project), 404);

        $this->projectUuid = $project->uuid;
        $this->resolvedProject = $project;
        $this->fillForm();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getProject()->title;
    }

    public function getProject(): Project
    {
        if ($this->resolvedProject === null) {
            $project = Project::query()->where('uuid', $this->projectUuid)->first();
            abort_unless($project !== null && $this->getMember()->can('view', $project), 404);
            $this->resolvedProject = $project;
        }

        return $this->resolvedProject;
    }

    public function canEdit(): bool
    {
        return $this->getMember()->can('update', $this->getProject());
    }

    public function form(Schema $schema): Schema
    {
        $textMax = (int) config('asr.projects.text_max', 5000);
        $maxFiles = (int) config('asr.projects.attachments_max_files', 5);
        $maxKilobytes = ProjectSettings::attachmentMaxKb();

        return $schema
            ->model($this->getProject())
            ->statePath('data')
            ->disabled(fn (): bool => ! $this->canEdit())
            ->components([
                Section::make(__('projects.sections.details'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('title')
                            ->label(__('models.attributes.title'))
                            ->required()
                            ->maxLength((int) config('asr.projects.title_max', 160))
                            ->columnSpanFull(),
                        Textarea::make('summary')
                            ->label(__('models.attributes.summary'))
                            ->required()
                            ->rows(3)
                            ->maxLength((int) config('asr.projects.summary_max', 500))
                            ->columnSpanFull(),
                        Select::make('category')
                            ->label(__('models.attributes.project_category'))
                            ->options(ProjectCategory::class)
                            ->required()
                            ->native(false),
                        Select::make('cause_ids')
                            ->label(__('models.attributes.causes'))
                            ->helperText(__('projects.fields.causes_help'))
                            ->multiple()
                            ->native(false)
                            ->options(fn (): array => Cause::query()->active()->ordered()->get()
                                ->mapWithKeys(fn (Cause $cause): array => [(int) $cause->getKey() => $cause->name])
                                ->all()),
                        Textarea::make('problem')
                            ->label(__('models.attributes.problem'))
                            ->helperText(__('projects.fields.problem_help'))
                            ->rows(4)
                            ->maxLength($textMax)
                            ->columnSpanFull(),
                        TextInput::make('target_community')
                            ->label(__('models.attributes.target_community'))
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Textarea::make('solution')
                            ->label(__('models.attributes.solution'))
                            ->rows(4)
                            ->maxLength($textMax)
                            ->columnSpanFull(),
                        TextInput::make('budget_estimate')
                            ->label(__('models.attributes.budget_estimate'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999999999),
                        TextInput::make('duration_months')
                            ->label(__('models.attributes.duration_months'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(60),
                        Textarea::make('required_support')
                            ->label(__('models.attributes.required_support'))
                            ->rows(3)
                            ->maxLength($textMax)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('models.attributes.attachments'))
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->visible(fn (): bool => $this->canEdit())
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('attachments')
                            ->label(__('models.attributes.attachments'))
                            ->collection(Project::ATTACHMENTS_COLLECTION)
                            ->disk('local')
                            ->visibility('private')
                            ->multiple()
                            ->maxFiles($maxFiles)
                            ->maxSize($maxKilobytes)
                            ->acceptedFileTypes(Project::attachmentMimeTypes())
                            ->helperText(__('projects.fields.attachments_help', [
                                'count' => $maxFiles,
                                'size' => (int) round($maxKilobytes / 1024),
                            ])),
                    ]),
            ]);
    }

    /**
     * Saves the content (ProjectService authorises again), then the attachments.
     */
    public function save(): void
    {
        $project = $this->freshProject();

        if (! $this->canEdit()) {
            $this->refuse(__('projects.errors.not_editable'));

            return;
        }

        $state = $this->form->getState();
        $data = Arr::only($state, ['title', 'summary', 'category', 'problem', 'target_community', 'solution', 'budget_estimate', 'duration_months', 'required_support', 'cause_ids']);
        $data['cause_ids'] = array_values(array_map('intval', (array) ($data['cause_ids'] ?? [])));

        if ($this->attempt(fn (User $member): mixed => app(ProjectService::class)->update($member, $project, $data), 'projects.toasts.saved')) {
            $this->form->model($project)->saveRelationships();
            $this->resolvedProject = null;
            $this->fillForm();
        }
    }

    /**
     * Team rows, lead first then by joining date.
     *
     * @return Collection<int, ProjectMember>
     */
    public function team(): Collection
    {
        return ProjectMember::query()
            ->with('user')
            ->where('project_id', $this->getProject()->getKey())
            ->orderByRaw("case role when 'lead' then 0 else 1 end")
            ->orderBy('joined_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * The submitted reviews as the team sees them: recommendation and public comment, never the reviewer or the
     * private comment.
     *
     * @return Collection<int, ProjectReview>
     */
    public function teamReviews(): Collection
    {
        return ProjectReview::query()
            ->select(['id', 'project_id', 'recommendation', 'public_comment', 'submitted_at'])
            ->where('project_id', $this->getProject()->getKey())
            ->whereNotNull('submitted_at')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Media>
     */
    public function attachments(): Collection
    {
        return Media::query()
            ->where('model_type', $this->getProject()->getMorphClass())
            ->where('model_id', $this->getProject()->getKey())
            ->where('collection_name', Project::ATTACHMENTS_COLLECTION)
            ->orderBy('order_column')
            ->get();
    }

    /**
     * The vote count once the member may see it (window closed), else null.
     */
    public function voteCount(): ?int
    {
        $project = $this->getProject();

        if ($project->voting_starts_at === null || ! $this->getMember()->can('viewVoteCount', $project)) {
            return null;
        }

        return $project->votes()->count();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label(fn (): string => __($this->getProject()->status === ProjectStatus::NeedsChanges ? 'projects.actions.resubmit' : 'projects.actions.submit'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->visible(fn (): bool => $this->getMember()->can('submit', $this->getProject()))
                ->requiresConfirmation()
                ->modalDescription(__('projects.actions.submit_description'))
                ->action(fn (): bool => $this->attempt(
                    function (User $member): void {
                        app(ProjectService::class)->submit($member, $this->freshProject());
                    },
                    'projects.toasts.submitted',
                )),
            Action::make('withdraw')
                ->label(__('projects.actions.withdraw'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (): bool => $this->getMember()->can('withdraw', $this->getProject()))
                ->requiresConfirmation()
                ->modalDescription(__('projects.actions.withdraw_description'))
                ->action(fn (): bool => $this->attempt(
                    function (User $member): void {
                        app(ProjectService::class)->withdraw($member, $this->freshProject());
                    },
                    'projects.toasts.withdrawn',
                )),
            Action::make('start')
                ->label(__('projects.actions.start'))
                ->icon(Heroicon::OutlinedPlay)
                ->color('success')
                ->visible(fn (): bool => $this->getMember()->can('start', $this->getProject()))
                ->requiresConfirmation()
                ->action(fn (): bool => $this->attempt(
                    function (User $member): void {
                        app(ProjectWorkflow::class)->start($member, $this->freshProject());
                    },
                    'projects.toasts.started',
                )),
            Action::make('consent')
                ->label(fn (): string => __($this->getProject()->is_public ? 'projects.actions.make_private' : 'projects.actions.make_public'))
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->visible(fn (): bool => $this->getProject()->isLead($this->getMember()))
                ->modalHeading(__('projects.consent.heading'))
                ->modalDescription(__('projects.consent.description'))
                ->schema(fn (): array => $this->getProject()->is_public ? [] : [
                    Checkbox::make('consent')
                        ->label(__('projects.consent.checkbox'))
                        ->accepted(),
                ])
                ->action(function (): void {
                    $public = ! $this->freshProject()->is_public;

                    $this->attempt(
                        fn (User $member): mixed => app(ProjectService::class)->update($member, $this->freshProject(), ['is_public' => $public]),
                        $public ? 'projects.toasts.made_public' : 'projects.toasts.made_private',
                    );
                }),
            Action::make('leave')
                ->label(__('projects.actions.leave'))
                ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
                ->color('gray')
                ->visible(fn (): bool => $this->getMember()->can('leave', $this->getProject()))
                ->requiresConfirmation()
                ->modalDescription(__('projects.actions.leave_description'))
                ->action(function (): void {
                    if ($this->attempt(
                        function (User $member): void {
                            app(ProjectService::class)->removeMember($member, $this->freshProject(), $member);
                        },
                        'projects.toasts.left',
                    )) {
                        $this->redirect(MyProjects::getUrl());
                    }
                }),
            Action::make('delete')
                ->label(__('projects.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->getMember()->can('delete', $this->getProject()))
                ->requiresConfirmation()
                ->modalDescription(__('projects.actions.delete_description'))
                ->action(function (): void {
                    if ($this->attempt(
                        function (User $member): void {
                            app(ProjectService::class)->delete($member, $this->freshProject());
                        },
                        'projects.toasts.deleted',
                    )) {
                        $this->redirect(MyProjects::getUrl());
                    }
                }),
        ];
    }

    /**
     * Adds an active student of the institution (search by name); ProjectService checks the cap and eligibility.
     */
    public function addMemberAction(): Action
    {
        return Action::make('addMember')
            ->label(__('projects.actions.add_member'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->size('sm')
            ->visible(fn (): bool => $this->getMember()->can('manageTeam', $this->getProject()))
            ->modalHeading(__('projects.actions.add_member'))
            ->schema([
                Select::make('user')
                    ->label(__('projects.fields.student'))
                    ->helperText(__('projects.fields.student_help', ['max' => ProjectSettings::maxTeamSize()]))
                    ->required()
                    ->searchable()
                    ->native(false)
                    ->getSearchResultsUsing(fn (string $search): array => $this->eligibleStudents()
                        ->where(fn (Builder $query): Builder => $query
                            ->where('name', 'like', '%'.addcslashes(trim($search), '%_\\').'%')
                            ->orWhere('name_ar', 'like', '%'.addcslashes(trim($search), '%_\\').'%'))
                        ->orderBy('name')
                        ->limit(20)
                        ->get()
                        ->mapWithKeys(fn (User $user): array => [$user->uuid => $user->display_name])
                        ->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => is_string($value)
                        ? $this->eligibleStudents()->where('uuid', $value)->first()?->display_name
                        : null),
            ])
            ->action(function (array $data): void {
                $student = $this->eligibleStudents()->where('uuid', (string) ($data['user'] ?? ''))->first();

                if ($student === null) {
                    $this->refuse(__('projects.errors.invalid_member'));

                    return;
                }

                $this->attempt(
                    function (User $lead) use ($student): void {
                        app(ProjectService::class)->addMember($lead, $this->freshProject(), $student);
                    },
                    'projects.toasts.member_added',
                );
            });
    }

    /**
     * Removes a member (lead only); the UUID argument is never trusted (re-resolved and authorised).
     */
    public function removeMemberAction(): Action
    {
        return Action::make('removeMember')
            ->label(__('projects.actions.remove_member'))
            ->icon(Heroicon::OutlinedUserMinus)
            ->iconButton()
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalDescription(__('projects.actions.remove_member_description'))
            ->action(function (array $arguments): void {
                $user = User::withoutInstitutionScope()
                    ->where('uuid', (string) ($arguments['member'] ?? ''))
                    ->whereIn('id', ProjectMember::query()->where('project_id', $this->getProject()->getKey())->select('user_id'))
                    ->first();

                if ($user === null) {
                    $this->refuse(__('projects.errors.not_member'));

                    return;
                }

                $this->attempt(
                    function (User $lead) use ($user): void {
                        app(ProjectService::class)->removeMember($lead, $this->freshProject(), $user);
                    },
                    'projects.toasts.member_removed',
                );
            });
    }

    /**
     * Active students of the project's institution who are not in the team.
     *
     * @return Builder<User>
     */
    protected function eligibleStudents(): Builder
    {
        $project = $this->getProject();

        return User::withoutInstitutionScope()
            ->where('institution_id', $project->institution_id)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('id', ProjectMember::query()->where('project_id', $project->getKey())->select('user_id'));
    }

    /**
     * Runs a service write and reports its outcome; business refusals become a danger notification.
     *
     * @param  Closure(User): mixed  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write($this->getMember());
        } catch (ProjectsException|AuthorizationException $exception) {
            $this->refuse($exception->getMessage());

            return false;
        } catch (ValidationException $exception) {
            $this->refuse((string) collect($exception->errors())->flatten()->first());

            return false;
        }

        $this->resolvedProject = null;
        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    private function fillForm(): void
    {
        $project = $this->getProject();

        $this->form->fill([
            ...$project->only(['title', 'summary', 'problem', 'target_community', 'solution', 'budget_estimate', 'duration_months', 'required_support']),
            'category' => $project->category->value,
            'cause_ids' => $project->causes()->pluck('causes.id')->map(fn (mixed $id): int => (int) $id)->all(),
        ]);
    }

    /**
     * The project reloaded before a write (status, team and reviews may have changed).
     */
    private function freshProject(): Project
    {
        $this->resolvedProject = null;

        return $this->getProject();
    }
}
