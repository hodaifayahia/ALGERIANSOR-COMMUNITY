<?php

namespace App\Support\Projects;

use App\Enums\ProjectMemberRole;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Erasure and export of a member's SRFP data (Phase 7 contract §10, ADR P7-H), called by PurgeDeletedAccount
 * (unrestricted) and ExportPersonalData. Erasure removes the member's team rows — a departing lead hands the project to
 * the oldest remaining member; a project left without members is force-deleted with its attachments — and votes.
 * Reviews they wrote stay; the account's force delete nulls their reviewer.
 */
final class ProjectEraser
{
    public function eraseMember(User $user): void
    {
        $memberships = ProjectMember::query()->where('user_id', $user->getKey())->get();

        foreach ($memberships as $membership) {
            $project = Project::withoutInstitutionScope()->withTrashed()->find($membership->project_id);

            DB::transaction(function () use ($membership, $project, $user): void {
                $membership->delete();

                if ($project === null) {
                    return;
                }

                $next = ProjectMember::query()
                    ->where('project_id', $project->getKey())
                    ->orderBy('joined_at')
                    ->orderBy('id')
                    ->first();

                if ($next === null) {
                    activity()->withoutLogging(fn (): ?bool => $project->forceDelete());

                    return;
                }

                if ($project->lead_id === (int) $user->getKey() || $project->lead_id === null) {
                    $next->forceFill(['role' => ProjectMemberRole::Lead])->save();
                    activity()->withoutLogging(fn (): bool => $project->forceFill(['lead_id' => $next->user_id])->save());
                }
            });
        }

        ProjectVote::query()->where('user_id', $user->getKey())->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function exportMember(User $user): array
    {
        $projects = ProjectMember::query()
            ->where('user_id', $user->getKey())
            ->get()
            ->map(function (ProjectMember $membership): ?array {
                $project = Project::withoutInstitutionScope()->withTrashed()->find($membership->project_id);

                return $project === null ? null : [
                    'title' => $project->title,
                    'role' => $membership->role->value,
                    'status' => $project->status->value,
                    'joined_at' => $membership->joined_at?->toIso8601String(),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'projects' => $projects,
            'reviews_written' => ProjectReview::query()->where('reviewer_id', $user->getKey())->count(),
            'votes' => ProjectVote::query()->where('user_id', $user->getKey())->count(),
        ];
    }
}
