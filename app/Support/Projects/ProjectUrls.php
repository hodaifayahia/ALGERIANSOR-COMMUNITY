<?php

namespace App\Support\Projects;

use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Shared\Pages\Incubator\MenteeJourney;
use App\Filament\Shared\Pages\Incubator\MyJourney;
use App\Filament\Shared\Pages\Incubator\PitchJury;
use App\Filament\Shared\Pages\Projects\ProjectVoting;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Projects\ReviewProject;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Throwable;

/**
 * Links to the projects and incubator pages of a member's home panel (Phase 7 contract §6), for notifications and
 * e-mails. Null when the member's panel has no page for the target, or the member may not open it.
 */
final class ProjectUrls
{
    /**
     * The team's workspace (students of the team).
     */
    public function workspace(Project $project, User $user): ?string
    {
        if (! $project->isMember($user)) {
            return null;
        }

        return $this->page($user, ProjectWorkspace::class, ['student'], ['project' => $project->uuid]);
    }

    /**
     * The reviewer's review page.
     */
    public function review(ProjectReview $review, User $user): ?string
    {
        if (! $review->isReviewer($user)) {
            return null;
        }

        return $this->page($user, ReviewProject::class, ['teacher'], ['review' => $review->uuid]);
    }

    public function voting(User $user): ?string
    {
        return $this->page($user, ProjectVoting::class, ['student', 'teacher']);
    }

    /**
     * The committee's view of the project (administrators who may view it).
     */
    public function committeeProject(Project $project, User $user): ?string
    {
        if ($user->homePanelId() !== 'admin' || ! $user->checkPermissionTo('View:Project')) {
            return null;
        }

        return $this->resource(ProjectResource::class, 'view', $project->uuid);
    }

    /**
     * Owner → MyJourney, mentor → MenteeJourney, committee → the resource view.
     */
    public function journey(MfiJourney $journey, User $user): ?string
    {
        if ($journey->isOwnedBy($user)) {
            return $this->page($user, MyJourney::class, ['student']);
        }

        if ($journey->isMentoredBy($user) && $user->homePanelId() === 'teacher') {
            return $this->page($user, MenteeJourney::class, ['teacher'], ['journey' => $journey->uuid]);
        }

        if ($user->homePanelId() === 'admin' && $user->checkPermissionTo('View:MfiJourney')) {
            return $this->resource(MfiJourneyResource::class, 'view', $journey->uuid);
        }

        return null;
    }

    public function pitchJury(PitchDay $day, User $user): ?string
    {
        return $this->page($user, PitchJury::class, ['teacher', 'admin'], ['day' => $day->uuid]);
    }

    /**
     * @param  class-string<Page>  $page
     * @param  list<string>  $panels
     * @param  array<string, mixed>  $parameters
     */
    private function page(User $user, string $page, array $panels, array $parameters = []): ?string
    {
        $panel = $user->homePanelId();

        if ($panel === null || ! in_array($panel, $panels, true)) {
            return null;
        }

        try {
            return $page::getUrl($parameters, panel: $panel);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  class-string<\Filament\Resources\Resource>  $resource
     */
    private function resource(string $resource, string $name, string $uuid): ?string
    {
        try {
            return $resource::getUrl($name, ['record' => $uuid], panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }
}
