<?php

namespace App\Filament\Shared\Pages\Projects;

use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Project;
use App\Models\ProjectVote;
use App\Policies\ProjectPolicy;
use App\Settings\ProjectSettings;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectVoting as Voting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

/**
 * Project voting (Phase 7 contract §8.1, ADR P7-F): open windows (vote / withdraw, days left) and closed results with
 * their counts, in the student and teacher panels while voting is enabled. Vote toggles take the project UUID, which
 * is re-resolved for the member's institution and authorised again by ProjectVoting.
 */
class ProjectVoting extends Page
{
    use CampusPage;

    public const array TABS = ['open', 'results'];

    protected static ?string $slug = 'project-voting';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.projects.project-voting';

    #[Url]
    public string $tab = 'open';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, ProjectPolicy::FEATURE)
            && ProjectSettings::votingEnabled();
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.project_voting');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.project_voting');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'open';
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'open';
    }

    /**
     * @return Collection<int, Project>
     */
    public function openProjects(): Collection
    {
        return app(Voting::class)->openFor($this->getMember())->with(['causes', 'members'])->get();
    }

    /**
     * @return Collection<int, Project>
     */
    public function closedProjects(): Collection
    {
        return app(Voting::class)->closedFor($this->getMember())->with('causes')->get();
    }

    /**
     * Ids of the open projects the member voted for.
     *
     * @return list<int>
     */
    public function votedIds(): array
    {
        return ProjectVote::query()
            ->where('user_id', $this->getMember()->getKey())
            ->pluck('project_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function toggleVote(string $project): void
    {
        abort_unless(static::canAccess(), 403);

        $target = app(Voting::class)->openFor($this->getMember())->where('uuid', $project)->first();

        if ($target === null) {
            $this->refuse(__('projects.errors.voting_not_open'));

            return;
        }

        $voting = app(Voting::class);
        $voted = $voting->hasVoted($this->getMember(), $target);

        try {
            $voted ? $voting->withdraw($this->getMember(), $target) : $voting->vote($this->getMember(), $target);
        } catch (ProjectsException|AuthorizationException $exception) {
            $this->refuse($exception instanceof AuthorizationException ? __('projects.errors.cannot_vote') : $exception->getMessage());

            return;
        }

        Notification::make()->success()->title(__($voted ? 'projects.toasts.vote_withdrawn' : 'projects.toasts.voted'))->send();
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }
}
