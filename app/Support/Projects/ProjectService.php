<?php

namespace App\Support\Projects;

use App\Enums\ProjectCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ProjectMemberAdded;
use App\Notifications\Projects\ProjectSubmitted;
use App\Notifications\Projects\ReviewAssigned;
use App\Policies\ProjectPolicy;
use App\Settings\ProjectSettings;
use App\Support\Campus\CampusParticipation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * SRFP projects and their team (Phase 7 contract §6): drafts, content (plain texts, lengths from `asr.projects`),
 * members of the lead's institution up to `max_team_size`, submission (ADR P7-D: a resubmission with reviews goes
 * straight back under review and reopens them) and withdrawal. Status changes go through ProjectWorkflow::transition().
 */
final class ProjectService
{
    /**
     * The content columns a team edits.
     */
    private const array CONTENT = [
        'title', 'summary', 'problem', 'target_community', 'solution', 'category', 'budget_estimate', 'duration_months',
        'required_support',
    ];

    /**
     * Filled before submission (with at least one cause).
     */
    private const array REQUIRED_TO_SUBMIT = ['problem', 'target_community', 'solution'];

    public function __construct(private ProjectWorkflow $workflow) {}

    /**
     * @param  array<string, mixed>  $data  §3 columns + `cause_ids`
     *
     * @throws ValidationException
     */
    public function create(User $lead, array $data): Project
    {
        Gate::forUser($lead)->authorize('create', Project::class);

        $institutionId = (int) $lead->institution_id;
        $attributes = $this->validated($data, $institutionId);

        return DB::transaction(function () use ($lead, $data, $attributes, $institutionId): Project {
            $project = Project::withoutInstitutionScope()->create([
                ...$attributes['content'],
                'institution_id' => $institutionId,
                'lead_id' => $lead->getKey(),
                'status' => ProjectStatus::Draft,
                'is_public' => $this->consent($data) ?? false,
            ]);

            ProjectMember::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $lead->getKey(),
                'role' => ProjectMemberRole::Lead,
                'joined_at' => now(),
            ]);

            $project->causes()->sync($attributes['cause_ids'] ?? []);

            return $project;
        });
    }

    /**
     * Updates the content while the team may edit it. The public-page consent (`is_public`) belongs to the lead, who
     * may also give or withdraw it alone at any status (privacy, ADR P7-G); other members' `is_public` is ignored.
     *
     * @param  array<string, mixed>  $data  §3 columns + `cause_ids`
     *
     * @throws ValidationException
     */
    public function update(User $actor, Project $project, array $data): Project
    {
        $consent = $this->consent($data);
        $content = array_diff_key($data, ['is_public' => true]);

        if ($content === [] && $consent !== null) {
            abort_unless($project->isLead($actor) && Gate::forUser($actor)->allows('view', $project), 403);
            $project->forceFill(['is_public' => $consent])->save();

            return $project;
        }

        Gate::forUser($actor)->authorize('update', $project);

        $current = $project->only(self::CONTENT);
        $current['category'] = $project->category->value;
        $attributes = $this->validated([...$current, ...$content], (int) $project->institution_id);

        DB::transaction(function () use ($actor, $project, $content, $attributes, $consent): void {
            $project->fill($attributes['content']);

            if ($consent !== null && $project->isLead($actor)) {
                $project->is_public = $consent;
            }

            $project->save();

            if (array_key_exists('cause_ids', $content)) {
                $project->causes()->sync($attributes['cause_ids'] ?? []);
            }
        });

        return $project;
    }

    /**
     * @throws ProjectsException
     */
    public function addMember(User $lead, Project $project, User $student): void
    {
        Gate::forUser($lead)->authorize('manageTeam', $project);

        if ((int) $student->institution_id !== (int) $project->institution_id
            || $student->primaryRole() !== Role::Student
            || ! CampusParticipation::isParticipant($student, ProjectPolicy::FEATURE)) {
            throw new ProjectsException(__('projects.errors.invalid_member'));
        }

        DB::transaction(function () use ($project, $student): void {
            Project::withoutInstitutionScope()->whereKey($project->getKey())->lockForUpdate()->first();

            $members = ProjectMember::query()->where('project_id', $project->getKey());

            if ($members->clone()->where('user_id', $student->getKey())->exists()) {
                throw new ProjectsException(__('projects.errors.already_member'));
            }

            if ($members->clone()->count() >= ProjectSettings::maxTeamSize()) {
                throw new ProjectsException(__('projects.errors.team_full', ['max' => ProjectSettings::maxTeamSize()]));
            }

            ProjectMember::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $student->getKey(),
                'role' => ProjectMemberRole::Member,
                'joined_at' => now(),
            ]);
        });

        $project->unsetRelation('members');
        $student->notify(new ProjectMemberAdded($project, $lead));
    }

    /**
     * The lead removes a member, or a member leaves; the lead is never removed.
     *
     * @throws ProjectsException
     */
    public function removeMember(User $actor, Project $project, User $member): void
    {
        if ($project->isLead($member)) {
            throw new ProjectsException(__('projects.errors.lead_stays'));
        }

        Gate::forUser($actor)->authorize($actor->is($member) ? 'leave' : 'manageTeam', $project);

        $deleted = ProjectMember::query()
            ->where('project_id', $project->getKey())
            ->where('user_id', $member->getKey())
            ->delete();

        if ($deleted === 0) {
            throw new ProjectsException(__('projects.errors.not_member'));
        }

        $project->unsetRelation('members');
    }

    /**
     * Draft → submitted (committee notified); after changes were requested, a project with reviews goes straight under
     * review: every review is reopened (scores kept as a draft) and its reviewer gets ReviewAssigned again (P7-D).
     *
     * @throws ProjectsException|ValidationException
     */
    public function submit(User $lead, Project $project): void
    {
        Gate::forUser($lead)->authorize('submit', $project);

        $errors = [];

        foreach (self::REQUIRED_TO_SUBMIT as $column) {
            if (blank($project->{$column})) {
                $errors[$column] = __('projects.errors.required_to_submit', ['field' => __('models.attributes.'.$column)]);
            }
        }

        if (! $project->causes()->exists()) {
            $errors['cause_ids'] = __('projects.errors.cause_required');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $reopens = $project->status === ProjectStatus::NeedsChanges && $project->reviews()->exists();

        if (! $reopens) {
            $this->workflow->transition($lead, $project, ProjectStatus::Submitted, null, ['submitted_at' => now()]);
        } else {
            DB::transaction(function () use ($lead, $project): void {
                $this->workflow->transition($lead, $project, ProjectStatus::UnderReview, null, ['submitted_at' => now()]);
                ProjectReview::query()->where('project_id', $project->getKey())->update(['submitted_at' => null]);
            });

            ProjectReview::query()
                ->with('reviewer')
                ->where('project_id', $project->getKey())
                ->get()
                ->each(fn (ProjectReview $review) => $review->reviewer?->notify(new ReviewAssigned($review, $lead)));
        }

        app(ProjectCommittee::class)
            ->for((int) $project->institution_id, 'Update:Project')
            ->where('users.id', '!=', $lead->getKey())
            ->get()
            ->each(fn (User $member) => $member->notify(new ProjectSubmitted($project, $lead)));
    }

    /**
     * Submitted → draft (before any reviewer is assigned).
     */
    public function withdraw(User $lead, Project $project): void
    {
        Gate::forUser($lead)->authorize('withdraw', $project);

        $this->workflow->transition($lead, $project, ProjectStatus::Draft);
    }

    /**
     * The lead deletes a draft; the committee deletes any project (soft delete).
     */
    public function delete(User $actor, Project $project): void
    {
        Gate::forUser($actor)->authorize('delete', $project);

        $project->delete();
    }

    /**
     * The consent flag when given, else null.
     *
     * @param  array<string, mixed>  $data
     */
    private function consent(array $data): ?bool
    {
        return array_key_exists('is_public', $data) ? (bool) $data['is_public'] : null;
    }

    /**
     * The validated content columns (trimmed plain texts, empty → null) and the active causes of the institution.
     *
     * @param  array<string, mixed>  $data
     * @return array{content: array<string, mixed>, cause_ids?: list<int>}
     *
     * @throws ValidationException
     */
    private function validated(array $data, int $institutionId): array
    {
        foreach (self::CONTENT as $column) {
            if (is_string($data[$column] ?? null)) {
                $data[$column] = trim($data[$column]) === '' ? null : trim($data[$column]);
            }
        }

        if (($data['category'] ?? null) instanceof ProjectCategory) {
            $data['category'] = $data['category']->value;
        }

        $textMax = (int) config('asr.projects.text_max', 5000);

        $validator = Validator::make($data, [
            'title' => ['required', 'string', 'max:'.(int) config('asr.projects.title_max', 160)],
            'summary' => ['required', 'string', 'max:'.(int) config('asr.projects.summary_max', 500)],
            'category' => ['required', Rule::enum(ProjectCategory::class)],
            'problem' => ['nullable', 'string', 'max:'.$textMax],
            'target_community' => ['nullable', 'string', 'max:500'],
            'solution' => ['nullable', 'string', 'max:'.$textMax],
            'required_support' => ['nullable', 'string', 'max:'.$textMax],
            'budget_estimate' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:60'],
            'cause_ids' => ['sometimes', 'nullable', 'array'],
            'cause_ids.*' => ['integer'],
        ], [], collect(self::CONTENT)
            ->mapWithKeys(fn (string $column): array => [$column => __('models.attributes.'.($column === 'category' ? 'project_category' : $column))])
            ->put('cause_ids', __('models.attributes.causes'))
            ->all());

        $valid = $validator->validate();

        $content = [];

        foreach (self::CONTENT as $column) {
            $content[$column] = $valid[$column] ?? null;
        }

        $content['budget_estimate'] = $content['budget_estimate'] === null ? null : number_format((float) $content['budget_estimate'], 2, '.', '');
        $content['duration_months'] = $content['duration_months'] === null ? null : (int) $content['duration_months'];

        $result = ['content' => $content];

        if (array_key_exists('cause_ids', $data)) {
            $requested = array_map('intval', (array) ($valid['cause_ids'] ?? []));
            $causes = Cause::withoutInstitutionScope()
                ->active()
                ->whereIn('id', $requested)
                ->where(fn ($query) => $query->whereNull('institution_id')->orWhere('institution_id', $institutionId))
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            if (count($causes) !== count(array_unique($requested))) {
                throw ValidationException::withMessages(['cause_ids' => __('projects.errors.invalid_cause')]);
            }

            $result['cause_ids'] = $causes;
        }

        return $result;
    }
}
