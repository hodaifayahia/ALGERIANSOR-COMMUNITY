<?php

namespace App\Support\Projects;

use App\Models\Project;
use App\Models\ProjectVote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Support voting on showcased SRFP projects (Phase 7 contract §6, ADR P7-F): the committee opens a window (starting
 * now, ending in the future, at most `asr.projects.voting_max_days` days) and may close it early; participants of the
 * institution outside the team give one vote per project while it is open. Windows close by time (no command). Votes
 * are rate limited (`projects:votes:{user}`) and not logged.
 */
final class ProjectVoting
{
    public const string EVENT_OPENED = 'voting_opened';

    public const string EVENT_CLOSED = 'voting_closed';

    /**
     * @throws ProjectsException
     */
    public function open(User $actor, Project $project, CarbonImmutable $endsAt): void
    {
        Gate::forUser($actor)->authorize('manageVoting', $project);

        $now = CarbonImmutable::now();
        $maxDays = (int) config('asr.projects.voting_max_days', 30);

        if ($endsAt->lte($now) || $endsAt->gt($now->addDays($maxDays))) {
            throw new ProjectsException(__('projects.errors.voting_window', ['days' => $maxDays]));
        }

        $this->setWindow($actor, $project, ['voting_starts_at' => $now, 'voting_ends_at' => $endsAt], self::EVENT_OPENED);
    }

    /**
     * @throws ProjectsException
     */
    public function close(User $actor, Project $project): void
    {
        Gate::forUser($actor)->authorize('manageVoting', $project);

        if (! $project->votingIsOpen()) {
            throw new ProjectsException(__('projects.errors.voting_not_open'));
        }

        $this->setWindow($actor, $project, ['voting_ends_at' => CarbonImmutable::now()], self::EVENT_CLOSED);
    }

    /**
     * Idempotent: a second vote changes nothing.
     *
     * @throws ProjectsException
     */
    public function vote(User $voter, Project $project): void
    {
        $this->throttle($voter);

        Gate::forUser($voter)->authorize('vote', $project);

        ProjectVote::query()->insertOrIgnore([
            'project_id' => $project->getKey(),
            'user_id' => $voter->getKey(),
            'created_at' => now(),
        ]);
    }

    /**
     * @throws ProjectsException
     */
    public function withdraw(User $voter, Project $project): void
    {
        $this->throttle($voter);

        Gate::forUser($voter)->authorize('vote', $project);

        ProjectVote::query()
            ->where('project_id', $project->getKey())
            ->where('user_id', $voter->getKey())
            ->delete();
    }

    public function hasVoted(User $voter, Project $project): bool
    {
        return ProjectVote::query()
            ->where('project_id', $project->getKey())
            ->where('user_id', $voter->getKey())
            ->exists();
    }

    /**
     * Showcased projects of the voter's institution whose window is open, closing soonest first.
     *
     * @return Builder<Project>
     */
    public function openFor(User $voter): Builder
    {
        return Project::withoutInstitutionScope()
            ->where('institution_id', $voter->institution_id)
            ->showcased()
            ->votingOpen()
            ->orderBy('voting_ends_at')
            ->orderBy('id');
    }

    /**
     * Showcased projects of the voter's institution whose window closed in the last 90 days, most votes first.
     *
     * @return Builder<Project>
     */
    public function closedFor(User $voter): Builder
    {
        $now = now();

        return Project::withoutInstitutionScope()
            ->where('institution_id', $voter->institution_id)
            ->showcased()
            ->whereNotNull('voting_starts_at')
            ->where('voting_ends_at', '<=', $now)
            ->where('voting_ends_at', '>=', $now->copy()->subDays(90))
            ->withCount('votes')
            ->orderByDesc('votes_count')
            ->orderByDesc('voting_ends_at');
    }

    /**
     * @param  array<string, mixed>  $window
     */
    private function setWindow(User $actor, Project $project, array $window, string $event): void
    {
        activity()->withoutLogging(fn (): bool => $project->forceFill($window)->save());

        activity()
            ->performedOn($project)
            ->causedBy($actor)
            ->event($event)
            ->withProperties([
                'voting_starts_at' => $project->voting_starts_at?->toIso8601String(),
                'voting_ends_at' => $project->voting_ends_at?->toIso8601String(),
            ])
            ->log($event);
    }

    /**
     * @throws ProjectsException
     */
    private function throttle(User $voter): void
    {
        $allowed = RateLimiter::attempt(
            'projects:votes:'.$voter->getKey(),
            (int) config('asr.projects.limits.votes_per_minute', 30),
            fn (): bool => true,
            60,
        );

        if ($allowed === false) {
            throw new ProjectsException(__('projects.errors.too_many_votes'));
        }
    }
}
