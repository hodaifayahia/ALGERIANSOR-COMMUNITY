<?php

namespace App\Support\Search\Sources;

use App\Enums\ProjectStatus;
use App\Enums\SearchType;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Projects\ReviewProject;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * Projects (Phase 9 contract §6.1), mirroring ProjectPolicy::view. Students see the projects of their institution they
 * are a team member or reviewer of, plus the showcased ones once their voting was scheduled (ProjectWorkspace).
 * Teachers have no project page but the review one, so their panel lists the projects they review (ReviewProject).
 * In `/admin`, holders of ViewAny:Project see every project of the institution view (ProjectResource).
 */
final class ProjectsSource extends PanelSource
{
    public const array COLUMNS = ['projects.title', 'projects.summary'];

    public function type(): SearchType
    {
        return SearchType::Projects;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        return match ($panelId) {
            'student' => CampusParticipation::isParticipant($viewer, ProjectPolicy::FEATURE),
            'teacher' => CampusParticipation::isTeacherParticipant($viewer, ProjectPolicy::FEATURE),
            default => self::adminHolds($viewer, $panelId, 'ViewAny:Project'),
        };
    }

    /**
     * @return Builder<Project>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = Project::query();
        $viewerId = (int) $viewer->getKey();
        $panel = $this->panel();

        if ($panel === 'teacher') {
            $query->where('projects.institution_id', $viewer->institution_id)
                ->whereHas('reviews', fn (Builder $reviews): Builder => $reviews->where('reviewer_id', $viewerId))
                ->with(['reviews' => fn (HasMany $reviews): HasMany => $reviews->select(['id', 'uuid', 'project_id', 'reviewer_id'])->where('reviewer_id', $viewerId)->orderBy('id')]);
        } elseif ($panel !== 'admin') {
            $query->where('projects.institution_id', $viewer->institution_id)
                ->where(fn (Builder $visible): Builder => $visible
                    ->whereHas('members', fn (Builder $members): Builder => $members->where('user_id', $viewerId))
                    ->orWhereHas('reviews', fn (Builder $reviews): Builder => $reviews->where('reviewer_id', $viewerId))
                    ->orWhere(fn (Builder $showcased): Builder => $showcased
                        ->whereIn('projects.status', array_map(fn (ProjectStatus $status): string => $status->value, ProjectStatus::showcasedCases()))
                        ->whereNotNull('projects.voting_starts_at')));
        }

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Project) {
            throw new InvalidArgumentException('ProjectsSource expects a project.');
        }

        return new SearchHit(
            type: $this->type(),
            title: $record->title,
            excerpt: self::excerpt($record->summary),
            url: match ($panelId) {
                'admin' => ProjectResource::getUrl('view', ['record' => $record], panel: 'admin'),
                'teacher' => $this->reviewUrl($record),
                default => ProjectWorkspace::getUrl(['project' => $record], panel: $panelId),
            },
            date: $record->created_at,
        );
    }

    private function reviewUrl(Project $project): string
    {
        $review = $project->reviews->first();

        if (! $review instanceof ProjectReview) {
            throw new InvalidArgumentException('A teacher hit needs the review of the teacher.');
        }

        return ReviewProject::getUrl(['review' => $review], panel: 'teacher');
    }
}
