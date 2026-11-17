<?php

namespace App\Support\Incubator;

use App\Enums\MfiStage;
use App\Enums\Role;
use App\Enums\StageSubmissionStatus;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\Project;
use App\Models\User;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\MentorFeedbackPosted;
use App\Notifications\Incubator\StageReviewed;
use App\Notifications\Incubator\StageSubmitted;
use App\Policies\MfiJourneyPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ProjectCommittee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;

/**
 * MFI journeys (Phase 7 contract §6): start, details, versioned Lean Canvas (a new version only when a block changed),
 * mentors, stage submissions with private evidence reviewed by the mentor or the committee, and mentor feedback.
 * Stage reviews are audited on the journey (`stage_approved`, `stage_returned`).
 */
final class JourneyService
{
    public const string EVENT_APPROVED = 'stage_approved';

    public const string EVENT_RETURNED = 'stage_returned';

    /**
     * @param  array<string, mixed>  $data  venture_name, tagline, is_social_enterprise, project_id, is_public
     *
     * @throws ValidationException|IncubatorException
     */
    public function start(User $student, array $data): MfiJourney
    {
        Gate::forUser($student)->authorize('create', MfiJourney::class);

        $institutionId = (int) $student->institution_id;
        $attributes = $this->details($student, $institutionId, $data);

        return DB::transaction(fn (): MfiJourney => MfiJourney::withoutInstitutionScope()->create([
            ...$attributes,
            'institution_id' => $institutionId,
            'user_id' => $student->getKey(),
            'stage' => MfiStage::Idea,
        ]));
    }

    /**
     * @param  array<string, mixed>  $data  venture_name, tagline, is_social_enterprise, project_id, is_public
     *
     * @throws ValidationException|IncubatorException
     */
    public function updateDetails(User $student, MfiJourney $journey, array $data): MfiJourney
    {
        Gate::forUser($student)->authorize('update', $journey);

        $journey->update($this->details($student, $journey->institution_id, [
            'venture_name' => $journey->venture_name,
            'tagline' => $journey->tagline,
            'is_social_enterprise' => $journey->is_social_enterprise,
            'project_id' => $journey->project_id,
            'is_public' => $journey->is_public,
            ...$data,
        ]));

        return $journey;
    }

    /**
     * Saves the canvas: blocks not given keep their latest value; an unchanged save returns the latest version.
     *
     * @param  array<string, string|null>  $blocks
     *
     * @throws ValidationException
     */
    public function saveCanvas(User $student, MfiJourney $journey, array $blocks): LeanCanvas
    {
        Gate::forUser($student)->authorize('update', $journey);

        $max = (int) config('asr.incubator.canvas_block_max', 2000);

        return DB::transaction(function () use ($student, $journey, $blocks, $max): LeanCanvas {
            MfiJourney::withoutInstitutionScope()->whereKey($journey->getKey())->lockForUpdate()->first();

            $latest = LeanCanvas::query()->where('mfi_journey_id', $journey->getKey())->orderByDesc('version')->first();
            $current = $latest?->blocks() ?? array_fill_keys(LeanCanvas::BLOCKS, null);
            $next = [];
            $errors = [];

            foreach (LeanCanvas::BLOCKS as $block) {
                $value = array_key_exists($block, $blocks) ? trim((string) $blocks[$block]) : (string) $current[$block];
                $next[$block] = $value === '' ? null : $value;

                if (mb_strlen($value) > $max) {
                    $errors[$block] = __('incubator.errors.block_too_long', ['max' => $max]);
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            if ($latest !== null && $next === $current) {
                return $latest;
            }

            if ($latest === null && array_filter($next) === []) {
                throw ValidationException::withMessages(['problem' => __('incubator.errors.canvas_empty')]);
            }

            return LeanCanvas::query()->create([
                ...$next,
                'mfi_journey_id' => $journey->getKey(),
                'version' => ($latest->version ?? 0) + 1,
                'author_id' => $student->getKey(),
            ]);
        });
    }

    /**
     * @throws IncubatorException
     */
    public function chooseMentor(User $student, MfiJourney $journey, ?User $teacher): void
    {
        Gate::forUser($student)->authorize('update', $journey);

        $this->setMentor($student, $journey, $teacher);
    }

    /**
     * @throws IncubatorException
     */
    public function assignMentor(User $actor, MfiJourney $journey, ?User $teacher): void
    {
        Gate::forUser($actor)->authorize('assignMentor', $journey);

        $this->setMentor($actor, $journey, $teacher);
    }

    /**
     * @throws IncubatorException
     */
    public function dropMentee(User $teacher, MfiJourney $journey): void
    {
        if (! $journey->isMentoredBy($teacher)) {
            throw self::refusal('not_mentor');
        }

        $journey->update(['mentor_id' => null]);
    }

    /**
     * Submits the current stage with notes and optional private evidence. The idea stage needs a latest canvas with the
     * problem, the solution and the unique value proposition.
     *
     * @param  list<TemporaryUploadedFile|UploadedFile>  $files
     *
     * @throws ValidationException|IncubatorException
     */
    public function submitStage(User $student, MfiJourney $journey, string $notes, array $files = []): MfiStageSubmission
    {
        Gate::forUser($student)->authorize('submitStage', $journey);

        $notes = trim($notes);
        $max = (int) config('asr.incubator.notes_max', 5000);

        if ($notes === '' || mb_strlen($notes) > $max) {
            throw ValidationException::withMessages(['notes' => __('incubator.errors.notes', ['max' => $max])]);
        }

        $files = array_values($files);
        $this->validateFiles($files);

        if ($journey->stage === MfiStage::Idea) {
            $canvas = LeanCanvas::query()->where('mfi_journey_id', $journey->getKey())->orderByDesc('version')->first();

            if ($canvas === null || blank($canvas->problem) || blank($canvas->solution) || blank($canvas->unique_value_proposition)) {
                throw self::refusal('canvas_required');
            }
        }

        $submission = DB::transaction(function () use ($journey, $notes, $files): MfiStageSubmission {
            MfiJourney::withoutInstitutionScope()->whereKey($journey->getKey())->lockForUpdate()->first();

            if ($journey->pendingSubmission()->exists()) {
                throw self::refusal('already_pending');
            }

            $submission = MfiStageSubmission::query()->create([
                'mfi_journey_id' => $journey->getKey(),
                'stage' => $journey->stage,
                'notes' => $notes,
                'status' => StageSubmissionStatus::Pending,
            ]);

            foreach ($files as $file) {
                try {
                    $submission->addMedia($file)->toMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION);
                } catch (FileCannotBeAdded) {
                    throw self::refusal('invalid_file');
                }
            }

            return $submission;
        });

        $mentor = $journey->mentor;
        $recipients = $mentor !== null && Gate::forUser($mentor)->allows('reviewStage', $journey)
            ? collect([$mentor])
            : app(ProjectCommittee::class)->for($journey->institution_id, 'Update:MfiJourney')->get();

        Notification::send(
            $recipients->reject(fn (User $user): bool => $user->is($student)),
            new StageSubmitted($submission, $student),
        );

        return $submission;
    }

    /**
     * Approve moves the journey to the next stage (approving the launch stage marks it launched); return needs a note.
     *
     * @throws ValidationException|IncubatorException
     */
    public function reviewStage(User $reviewer, MfiStageSubmission $submission, bool $approve, ?string $note): void
    {
        if (! $submission->isPending()) {
            throw self::refusal('not_pending');
        }

        Gate::forUser($reviewer)->authorize('review', $submission);

        $note = trim((string) $note);

        if (mb_strlen($note) > 1000 || (! $approve && $note === '')) {
            throw ValidationException::withMessages(['review_note' => __('incubator.errors.note_required')]);
        }

        $journey = DB::transaction(function () use ($reviewer, $submission, $approve, $note): MfiJourney {
            $locked = MfiStageSubmission::query()->whereKey($submission->getKey())->lockForUpdate()->first();
            $journey = MfiJourney::withoutInstitutionScope()->whereKey($submission->mfi_journey_id)->lockForUpdate()->first();

            if ($locked === null || $journey === null || ! $locked->isPending()) {
                throw self::refusal('not_pending');
            }

            $locked->update([
                'status' => $approve ? StageSubmissionStatus::Approved : StageSubmissionStatus::Returned,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note === '' ? null : $note,
            ]);

            if ($approve && $locked->stage === $journey->stage) {
                $next = $journey->stage->next();
                $journey->update($next !== null ? ['stage' => $next] : ['launched_at' => now()]);
            }

            $event = $approve ? self::EVENT_APPROVED : self::EVENT_RETURNED;

            activity()
                ->performedOn($journey)
                ->causedBy($reviewer)
                ->event($event)
                ->withProperties(['stage' => $locked->stage->value, 'submission_uuid' => $locked->uuid, 'note' => $note === '' ? null : $note])
                ->log($event);

            $submission->setRawAttributes($locked->getAttributes(), true);

            return $journey;
        });

        $student = $journey->student;

        if ($student !== null && ! $student->is($reviewer)) {
            $student->notify(new StageReviewed($submission, $reviewer));
        }
    }

    /**
     * @throws ValidationException|IncubatorException
     */
    public function postFeedback(User $author, MfiJourney $journey, string $body, ?LeanCanvas $canvas = null): MfiFeedback
    {
        Gate::forUser($author)->authorize('mentor', $journey);

        $body = trim($body);
        $max = (int) config('asr.incubator.feedback_max', 2000);

        if ($body === '' || mb_strlen($body) > $max) {
            throw ValidationException::withMessages(['body' => __('incubator.errors.feedback', ['max' => $max])]);
        }

        if ($canvas !== null && $canvas->mfi_journey_id !== (int) $journey->getKey()) {
            throw self::refusal('not_allowed');
        }

        $key = 'incubator:feedback:'.$author->getKey();
        $limit = max(1, (int) config('asr.incubator.limits.feedback_per_hour', 30));

        if (! RateLimiter::attempt($key, $limit, static fn (): bool => true, 3600)) {
            throw self::refusal('rate_limited', ['seconds' => RateLimiter::availableIn($key)]);
        }

        $feedback = MfiFeedback::query()->create([
            'mfi_journey_id' => $journey->getKey(),
            'author_id' => $author->getKey(),
            'lean_canvas_id' => $canvas?->getKey(),
            'body' => $body,
        ]);

        $student = $journey->student;

        if ($student !== null && ! $student->is($author)) {
            $student->notify(new MentorFeedbackPosted($feedback, $author));
        }

        return $feedback;
    }

    /**
     * The journeys the teacher mentors in their institution, those awaiting a review first.
     *
     * @return Builder<MfiJourney>
     */
    public function menteesOf(User $teacher): Builder
    {
        return MfiJourney::withoutInstitutionScope()
            ->where('institution_id', $teacher->institution_id)
            ->where('mentor_id', $teacher->getKey())
            ->withExists('pendingSubmission')
            ->orderByDesc('pending_submission_exists')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    /**
     * Active teachers of the journey's institution taking part in the incubator, who may mentor it.
     *
     * @return Builder<User>
     */
    public function mentorCandidates(MfiJourney $journey): Builder
    {
        return User::withoutInstitutionScope()
            ->active()
            ->role(Role::Teacher->value)
            ->where('users.institution_id', $journey->institution_id)
            ->whereKeyNot($journey->user_id);
    }

    /**
     * A refusal with the message `incubator.errors.<key>`.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function refusal(string $key, array $replace = []): IncubatorException
    {
        $message = __('incubator.errors.'.$key, $replace);

        return new IncubatorException(is_string($message) ? $message : $key);
    }

    /**
     * @throws IncubatorException
     */
    private function setMentor(User $actor, MfiJourney $journey, ?User $teacher): void
    {
        if ($teacher !== null && (
            $teacher->institution_id !== $journey->institution_id
            || $journey->isOwnedBy($teacher)
            || ! CampusParticipation::isTeacherParticipant($teacher, MfiJourneyPolicy::FEATURE)
        )) {
            throw self::refusal('invalid_mentor');
        }

        $changed = $journey->mentor_id !== ($teacher !== null ? (int) $teacher->getKey() : null);
        $journey->update(['mentor_id' => $teacher?->getKey()]);

        if ($changed && $teacher !== null && ! $teacher->is($actor)) {
            $teacher->notify(new MentorChosen($journey, $actor));
        }
    }

    /**
     * The validated detail columns; the SRFP project link must be one of the student's own projects.
     *
     * @param  array<string, mixed>  $data
     * @return array{venture_name: string, tagline: string|null, is_social_enterprise: bool, project_id: int|null, is_public: bool}
     *
     * @throws ValidationException|IncubatorException
     */
    private function details(User $student, int $institutionId, array $data): array
    {
        $name = trim((string) ($data['venture_name'] ?? ''));
        $tagline = trim((string) ($data['tagline'] ?? ''));
        $projectId = $data['project_id'] ?? null;
        $errors = [];

        if ($name === '' || mb_strlen($name) > 120) {
            $errors['venture_name'] = __('incubator.errors.venture_name');
        }

        if (mb_strlen($tagline) > 255) {
            $errors['tagline'] = __('incubator.errors.tagline');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if (filled($projectId)) {
            $project = is_numeric($projectId)
                ? Project::withoutInstitutionScope()->whereKey((int) $projectId)->where('institution_id', $institutionId)->first()
                : null;

            if ($project === null || ! $project->isMember($student)) {
                throw self::refusal('project_not_own');
            }
        }

        return [
            'venture_name' => $name,
            'tagline' => $tagline === '' ? null : $tagline,
            'is_social_enterprise' => (bool) ($data['is_social_enterprise'] ?? false),
            'project_id' => filled($projectId) ? (int) $projectId : null,
            'is_public' => (bool) ($data['is_public'] ?? false),
        ];
    }

    /**
     * @param  array<int, mixed>  $files
     *
     * @throws IncubatorException
     */
    private function validateFiles(array $files): void
    {
        if ($files === []) {
            return;
        }

        $maxFiles = max(1, (int) config('asr.incubator.evidence_max_files', 3));
        $maxKb = max(1, (int) config('asr.incubator.evidence_max_kb', 10240));

        if (count($files) > $maxFiles) {
            throw self::refusal('too_many_files', ['count' => $maxFiles]);
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                throw self::refusal('invalid_file');
            }
        }

        $validator = Validator::make(['files' => $files], [
            'files.*' => ['file', 'mimetypes:'.implode(',', MfiStageSubmission::evidenceMimeTypes()), 'max:'.$maxKb],
        ]);

        if ($validator->fails()) {
            throw self::refusal('invalid_file', ['kb' => $maxKb]);
        }
    }
}
