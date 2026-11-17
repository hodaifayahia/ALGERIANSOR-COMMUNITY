<?php

namespace App\Filament\Shared\Pages\Projects;

use App\Enums\ProjectCategory;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Project;
use App\Support\Projects\ProjectService;
use App\Support\Projects\ProjectsException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * My SRFP projects (Phase 7 contract §8.1): the student's projects as lead or member as cards, and the "new project"
 * action (title, summary, category → draft → workspace), in the student panel.
 */
class MyProjects extends Page
{
    use CampusPage;

    protected static ?string $slug = 'projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.projects.my-projects';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null && static::inPanel('student') && $user->can('create', Project::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_projects');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_projects');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * The member's projects (lead or member), last updated first.
     *
     * @return Collection<int, Project>
     */
    public function projects(): Collection
    {
        return Project::query()
            ->whereHas('members', fn ($query) => $query->where('user_id', $this->getMember()->getKey()))
            ->withCount('members')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    public function workspaceUrl(Project $project): string
    {
        return ProjectWorkspace::getUrl(['project' => $project->uuid]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('projects.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->getMember()->can('create', Project::class))
                ->modalHeading(__('projects.actions.create'))
                ->modalDescription(__('projects.actions.create_description'))
                ->schema([
                    TextInput::make('title')
                        ->label(__('models.attributes.title'))
                        ->required()
                        ->maxLength((int) config('asr.projects.title_max', 160)),
                    Textarea::make('summary')
                        ->label(__('models.attributes.summary'))
                        ->required()
                        ->rows(3)
                        ->maxLength((int) config('asr.projects.summary_max', 500)),
                    Select::make('category')
                        ->label(__('models.attributes.project_category'))
                        ->options(ProjectCategory::class)
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    try {
                        $project = app(ProjectService::class)->create($this->getMember(), $data);
                    } catch (ProjectsException|AuthorizationException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('projects.toasts.created'))->send();
                    $this->redirect($this->workspaceUrl($project));
                }),
        ];
    }
}
