<?php

namespace App\Support\Projects;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Notifications\Projects\ReviewAssigned;
use App\Policies\ProjectPolicy;
use App\Support\Campus\CampusParticipation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The committee's SRFP workflow (Phase 7 contract §6, ADR P7-C): reviewers, decisions, start and completion. Every
 * status change goes through transition(): ProjectStatus::canTransitionTo() under a row lock, one `status_changed`
 * activity entry (from, to, note) and ProjectStatusChanged to the team except the actor, after the commit.
 */
final class ProjectWorkflow
{
    public const string EVENT_STATUS_CHANGED = 'status_changed';

    public const string EVENT_REVIEWERS_ASSIGNED = 'reviewers_assigned';

    /**
     * Assigns active teacher participants of the project's institution; a submitted project goes under review. Already
     * assigned reviewers are skipped; each new reviewer gets ReviewAssigned.
     *
     * @param  iterable<User>  $reviewers
     *
     * @throws ProjectsException
     */
    public function assignReviewers(User $actor, Project $project, iterable $reviewers): void
    {
        Gate::forUser($actor)->authorize('assignReviewers', $project);

        $candidates = collect($reviewers)->unique(fn (User $reviewer): int => (int) $reviewer->getKey())->values();

        if ($candidates->isEmpty()) {
            throw new ProjectsException(__('projects.errors.no_reviewer'));
        }

        foreach ($candidates as $reviewer) {
            if ((int) $reviewer->institution_id !== (int) $project->institution_id
                || ! CampusParticipation::isTeacherParticipant($reviewer, ProjectPolicy::FEATURE)) {
                throw new ProjectsException(__('projects.errors.invalid_reviewer'));
            }
        }

        $created = DB::transaction(function () use ($actor, $project, $candidates): array {
            $existing = ProjectReview::query()
                ->where('project_id', $project->getKey())
                ->pluck('reviewer_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $created = [];

            foreach ($candidates as $reviewer) {
                if (in_array((int) $reviewer->getKey(), $existing, true)) {
                    continue;
                }

                $created[] = ProjectReview::query()->create([
                    'project_id' => $project->getKey(),
                    'reviewer_id' => $reviewer->getKey(),
                    'assigned_by' => $actor->getKey(),
                ])->setRelation('reviewer', $reviewer);
            }

            if ($created !== []) {
                activity()
                    ->performedOn($project)
                    ->causedBy($actor)
                    ->event(self::EVENT_REVIEWERS_ASSIGNED)
                    ->withProperties(['count' => count($created)])
                    ->log(self::EVENT_REVIEWERS_ASSIGNED);
            }

            return $created;
        });

        if ($project->status === ProjectStatus::Submitted) {
            $this->transition($actor, $project, ProjectStatus::UnderReview);
        }

        foreach ($created as $review) {
            $review->reviewer?->notify(new ReviewAssigned($review, $actor));
        }
    }

    /**
     * Removes a pending review (never a submitted one).
     */
    public function unassignReviewer(User $actor, ProjectReview $review): void
    {
        Gate::forUser($actor)->authorize('delete', $review);

        $review->delete();
    }

    /**
     * Needs changes, accepted or rejected (from under review). Accepting or rejecting needs at least one submitted
     * review; a note is required to request changes or reject, and is shown to the team.
     *
     * @throws ProjectsException|ValidationException
     */
    public function decide(User $actor, Project $project, ProjectStatus $decision, ?string $note): void
    {
        if (! in_array($decision, [ProjectStatus::NeedsChanges, ProjectStatus::Accepted, ProjectStatus::Rejected], true)) {
            throw new ProjectsException(__('projects.errors.invalid_transition'));
        }

        Gate::forUser($actor)->authorize('decide', $project);

        $note = self::note($note);

        if ($note === null && $decision !== ProjectStatus::Accepted) {
            throw ValidationException::withMessages(['note' => __('projects.errors.note_required')]);
        }

        if ($decision !== ProjectStatus::NeedsChanges && ! $project->submittedReviews()->exists()) {
            throw new ProjectsException(__('projects.errors.review_required'));
        }

        $this->transition($actor, $project, $decision, $note, [
            'decided_at' => now(),
            'decided_by' => $actor->getKey(),
            'decision_note' => $note,
        ]);
    }

    public function start(User $actor, Project $project): void
    {
        Gate::forUser($actor)->authorize('start', $project);

        $this->transition($actor, $project, ProjectStatus::InProgress);
    }

    public function complete(User $actor, Project $project, ?string $note): void
    {
        Gate::forUser($actor)->authorize('complete', $project);

        $this->transition($actor, $project, ProjectStatus::Completed, self::note($note), ['completed_at' => now()]);
    }

    /**
     * Changes the status (callers authorise first). Internal to the SRFP services (ProjectService uses it for submit
     * and withdraw).
     *
     * @param  array<string, mixed>  $attributes  extra columns written with the status
     *
     * @throws ProjectsException when the table of ProjectStatus::canTransitionTo() refuses the change
     *
     * @internal
     */
    public function transition(User $actor, Project $project, ProjectStatus $to, ?string $note = null, array $attributes = []): ProjectStatus
    {
        $from = DB::transaction(function () use ($actor, $project, $to, $note, $attributes): ProjectStatus {
            $locked = Project::withoutInstitutionScope()->whereKey($project->getKey())->lockForUpdate()->first();

            if ($locked === null || ! $locked->status->canTransitionTo($to)) {
                throw new ProjectsException(__('projects.errors.invalid_transition'));
            }

            $from = $locked->status;

            activity()->withoutLogging(fn (): bool => $locked->forceFill([...$attributes, 'status' => $to])->save());

            activity()
                ->performedOn($locked)
                ->causedBy($actor)
                ->event(self::EVENT_STATUS_CHANGED)
                ->withProperties(['from' => $from->value, 'to' => $to->value, 'note' => $note])
                ->log(self::EVENT_STATUS_CHANGED);

            $project->setRawAttributes($locked->getAttributes(), true);

            return $from;
        });

        $project->users()
            ->where('users.id', '!=', $actor->getKey())
            ->get()
            ->each(fn (User $member) => $member->notify(new ProjectStatusChanged($project, $from, $to, $note, $actor)));

        return $from;
    }

    /**
     * A trimmed note (plain text, `asr.projects.text_max`), or null when empty.
     */
    public static function note(?string $note): ?string
    {
        $note = Str::limit(trim((string) $note), (int) config('asr.projects.text_max', 5000), '');

        return $note === '' ? null : $note;
    }
}
