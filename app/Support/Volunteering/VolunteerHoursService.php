<?php

namespace App\Support\Volunteering;

use App\Enums\HoursStatus;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Notifications\Volunteering\VolunteerHoursReviewed;
use App\Notifications\Volunteering\VolunteerHoursSubmitted;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Volunteer hours (Phases 5-6 contract §6, ADR P56-L): logged by the volunteer (≤ 12 per entry, not in the future,
 * within the initiative dates), approved or rejected by the supervisor; approved hours are final. Reviews are audited
 * on the initiative (`hours_approved`, `hours_rejected` with `properties.hour_uuid`) and notify the volunteer; a new
 * entry notifies the supervisor.
 */
final class VolunteerHoursService
{
    public const string EVENT_APPROVED = 'hours_approved';

    public const string EVENT_REJECTED = 'hours_rejected';

    /**
     * @param  array<string, mixed>  $data  worked_on, hours, description, initiative_session_id
     *
     * @throws ValidationException|VolunteeringException
     */
    public function log(User $user, Initiative $initiative, array $data): VolunteerHour
    {
        if (Gate::forUser($user)->denies('logHours', $initiative)) {
            throw VolunteeringException::because('not_volunteer');
        }

        $hour = VolunteerHour::withoutInstitutionScope()->create([
            ...$this->attributes($initiative, $data),
            'institution_id' => $initiative->institution_id,
            'initiative_id' => $initiative->getKey(),
            'user_id' => $user->getKey(),
            'status' => HoursStatus::Pending,
        ]);

        $supervisor = $initiative->supervisor;

        if ($supervisor !== null && ! $supervisor->is($user)) {
            $supervisor->notify(new VolunteerHoursSubmitted($hour, $initiative, $user));
        }

        return $hour;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException|VolunteeringException
     */
    public function update(User $user, VolunteerHour $hour, array $data): VolunteerHour
    {
        Gate::forUser($user)->authorize('update', $hour);

        $initiative = $hour->initiative ?? throw VolunteeringException::because('not_allowed');

        $hour->fill($this->attributes($initiative, [
            'worked_on' => $hour->worked_on,
            'hours' => $hour->hours,
            'description' => $hour->description,
            'initiative_session_id' => $hour->initiative_session_id,
            ...$data,
        ]))->save();

        return $hour;
    }

    public function delete(User $user, VolunteerHour $hour): void
    {
        Gate::forUser($user)->authorize('delete', $hour);

        $hour->delete();
    }

    /**
     * @throws VolunteeringException
     */
    public function approve(User $reviewer, VolunteerHour $hour): void
    {
        $this->authorizeReview($reviewer, $hour);

        if (! $this->review($reviewer, $hour, HoursStatus::Approved)) {
            throw VolunteeringException::because('not_pending');
        }
    }

    /**
     * @throws ValidationException|VolunteeringException
     */
    public function reject(User $reviewer, VolunteerHour $hour, string $note): void
    {
        $this->authorizeReview($reviewer, $hour);

        $note = Str::limit(trim($note), 500, '');

        if ($note === '') {
            throw ValidationException::withMessages(['review_note' => __('volunteering.errors.note_required')]);
        }

        if (! $this->review($reviewer, $hour, HoursStatus::Rejected, $note)) {
            throw VolunteeringException::because('not_pending');
        }
    }

    /**
     * Approves every pending entry the reviewer may review; others are skipped.
     *
     * @param  iterable<VolunteerHour>  $hours
     */
    public function approveMany(User $reviewer, iterable $hours): int
    {
        $approved = 0;

        foreach ($hours as $hour) {
            if ($hour instanceof VolunteerHour && $this->review($reviewer, $hour, HoursStatus::Approved)) {
                $approved++;
            }
        }

        return $approved;
    }

    /**
     * The member's approved hours in their institution.
     */
    public function approvedTotal(User $user): float
    {
        return $this->total($user, HoursStatus::Approved);
    }

    /**
     * The member's hours awaiting review in their institution.
     */
    public function pendingTotal(User $user): float
    {
        return $this->total($user, HoursStatus::Pending);
    }

    /**
     * A reviewed entry is final ("not pending"); otherwise only whoever reviews the initiative's hours, never the
     * volunteer themself.
     *
     * @throws VolunteeringException
     */
    private function authorizeReview(User $reviewer, VolunteerHour $hour): void
    {
        if (! $hour->isPending()) {
            throw VolunteeringException::because('not_pending');
        }

        Gate::forUser($reviewer)->authorize('review', $hour);
    }

    private function total(User $user, HoursStatus $status): float
    {
        if ($user->institution_id === null) {
            return 0.0;
        }

        return round((float) VolunteerHour::withoutInstitutionScope()
            ->where('institution_id', $user->institution_id)
            ->where('user_id', $user->getKey())
            ->where('status', $status->value)
            ->sum('hours'), 2);
    }

    /**
     * Sets the review under a row lock; false when the entry is no longer pending or the reviewer may not review it.
     */
    private function review(User $reviewer, VolunteerHour $hour, HoursStatus $status, ?string $note = null): bool
    {
        if (Gate::forUser($reviewer)->denies('review', $hour)) {
            return false;
        }

        $reviewed = DB::transaction(function () use ($reviewer, $hour, $status, $note): bool {
            $locked = VolunteerHour::withoutInstitutionScope()->whereKey($hour->getKey())->lockForUpdate()->first();

            if ($locked === null || ! $locked->isPending()) {
                return false;
            }

            $locked->update([
                'status' => $status,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            $initiative = $locked->initiative;

            if ($initiative !== null) {
                $event = $status === HoursStatus::Approved ? self::EVENT_APPROVED : self::EVENT_REJECTED;

                activity()
                    ->performedOn($initiative)
                    ->causedBy($reviewer)
                    ->event($event)
                    ->withProperties(['hour_uuid' => $locked->uuid])
                    ->log($event);
            }

            $hour->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($reviewed) {
            $volunteer = $hour->user;
            $volunteer?->notify(new VolunteerHoursReviewed($hour, $reviewer));
        }

        return $reviewed;
    }

    /**
     * The validated entry columns.
     *
     * @param  array<string, mixed>  $data
     * @return array{worked_on: string, hours: string, description: string, initiative_session_id: int|null}
     *
     * @throws ValidationException
     */
    private function attributes(Initiative $initiative, array $data): array
    {
        $errors = [];
        $max = (float) config('asr.volunteering.max_hours_per_entry', 12);
        $descriptionMax = (int) config('asr.volunteering.description_max', 1000);

        $workedOn = $this->date($data['worked_on'] ?? null);
        $hours = $data['hours'] ?? null;
        $description = trim((string) ($data['description'] ?? ''));
        $sessionId = $data['initiative_session_id'] ?? null;

        if ($workedOn === null) {
            $errors['worked_on'] = __('volunteering.errors.date');
        } elseif ($workedOn->isAfter(CarbonImmutable::today())) {
            $errors['worked_on'] = __('volunteering.errors.future');
        } elseif ($workedOn->lessThan(CarbonImmutable::parse($initiative->starts_on)->startOfDay())
            || ($initiative->ends_on !== null && $workedOn->greaterThan(CarbonImmutable::parse($initiative->ends_on)->startOfDay()))) {
            $errors['worked_on'] = __('volunteering.errors.outside_dates');
        }

        if (! is_numeric($hours) || (float) $hours <= 0 || (float) $hours > $max) {
            $errors['hours'] = __('volunteering.errors.hours_cap', ['max' => (int) $max]);
        }

        if ($description === '' || mb_strlen($description) > $descriptionMax) {
            $errors['description'] = __('volunteering.errors.description', ['max' => $descriptionMax]);
        }

        if (filled($sessionId)) {
            $belongs = is_numeric($sessionId) && InitiativeSession::query()
                ->whereKey((int) $sessionId)
                ->where('initiative_id', $initiative->getKey())
                ->exists();

            if (! $belongs) {
                $errors['initiative_session_id'] = __('volunteering.errors.session_mismatch');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'worked_on' => (string) $workedOn?->toDateString(),
            'hours' => number_format((float) $hours, 2, '.', ''),
            'description' => $description,
            'initiative_session_id' => filled($sessionId) ? (int) $sessionId : null,
        ];
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
