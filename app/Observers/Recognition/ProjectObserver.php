<?php

namespace App\Observers\Recognition;

use App\Enums\PointSource;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Observers\Recognition\Concerns\RecordsPoints;

/**
 * Points for an accepted project (Phase 8 contract §6, ADR P8-H): when a project becomes accepted, every member of its
 * team (and its lead) earns `project_accepted` once. Later status changes are not reversed.
 */
class ProjectObserver
{
    use RecordsPoints;

    public function updated(Project $project): void
    {
        if (! $project->wasChanged('status') || $project->status !== ProjectStatus::Accepted) {
            return;
        }

        $previous = $project->getOriginal('status');

        if ($previous instanceof ProjectStatus && $previous->isShowcased()) {
            return;
        }

        $projectId = (int) $project->getKey();

        $this->afterCommit(function () use ($projectId): void {
            $fresh = Project::query()->find($projectId);

            if ($fresh === null) {
                return;
            }

            $memberIds = ProjectMember::query()
                ->where('project_id', $projectId)
                ->pluck('user_id')
                ->push($fresh->lead_id)
                ->filter()
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->values();

            foreach ($memberIds as $userId) {
                $this->awardPoints($userId, PointSource::ProjectAccepted, $fresh);
            }
        });
    }
}
