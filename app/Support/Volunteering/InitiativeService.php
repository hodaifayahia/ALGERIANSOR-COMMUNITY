<?php

namespace App\Support\Volunteering;

use App\Enums\InitiativeStatus;
use App\Enums\Role;
use App\Enums\VolunteerStatus;
use App\Models\Cause;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Notifications\Volunteering\VolunteerSignedUp;
use App\Support\Community\ContentSanitizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Volunteering initiatives (Phases 5-6 contract §6, ADR P56-L): writes, sessions, sign-up, withdrawal and removal.
 * Every write authorises the actor again (InitiativePolicy). Teachers supervise what they create; administrators
 * choose an active teacher of the institution (or nobody: the initiative is then reviewed by administrators).
 * Sign-up is immediate while slots remain (checked under a row lock); a removed volunteer cannot sign up again.
 */
final class InitiativeService
{
    private const array ATTRIBUTES = ['title', 'description', 'location', 'starts_on', 'ends_on', 'slots', 'status'];

    public function __construct(private readonly ContentSanitizer $sanitizer) {}

    /**
     * @param  array<string, mixed>  $data  title, description, location, starts_on, ends_on, slots, status, causes,
     *                                      supervisor_id (administrators), institution_id (national administrators)
     *
     * @throws ValidationException
     */
    public function create(User $supervisor, array $data): Initiative
    {
        Gate::forUser($supervisor)->authorize('create', Initiative::class);

        $institutionId = $supervisor->institution_id ?? (is_numeric($data['institution_id'] ?? null) ? (int) $data['institution_id'] : null);

        if ($institutionId === null) {
            throw ValidationException::withMessages(['institution_id' => __('volunteering.errors.not_allowed')]);
        }

        $attributes = $this->attributes($data);
        $attributes['supervisor_id'] = $supervisor->isAdministrator()
            ? $this->supervisorId($data['supervisor_id'] ?? null, $institutionId)
            : (int) $supervisor->getKey();

        return DB::transaction(function () use ($attributes, $institutionId, $data): Initiative {
            $initiative = Initiative::withoutInstitutionScope()->create([...$attributes, 'institution_id' => $institutionId]);
            $initiative->causes()->sync($this->causeIds($data['causes'] ?? [], $institutionId));

            return $initiative;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(User $actor, Initiative $initiative, array $data): Initiative
    {
        Gate::forUser($actor)->authorize('update', $initiative);

        $institutionId = (int) $initiative->institution_id;
        $attributes = $this->attributes([...$initiative->only(self::ATTRIBUTES), ...$data]);

        if ($actor->isAdministrator() && array_key_exists('supervisor_id', $data)) {
            $attributes['supervisor_id'] = $this->supervisorId($data['supervisor_id'], $institutionId);
        }

        DB::transaction(function () use ($initiative, $attributes, $institutionId, $data): void {
            $initiative->fill($attributes)->save();

            if (array_key_exists('causes', $data)) {
                $initiative->causes()->sync($this->causeIds($data['causes'], $institutionId));
            }
        });

        return $initiative;
    }

    public function delete(User $actor, Initiative $initiative): void
    {
        Gate::forUser($actor)->authorize('delete', $initiative);

        $initiative->delete();
    }

    /**
     * @param  array<string, mixed>  $data  title, starts_at, ends_at, location
     *
     * @throws ValidationException
     */
    public function addSession(User $actor, Initiative $initiative, array $data): InitiativeSession
    {
        Gate::forUser($actor)->authorize('update', $initiative);

        $startsAt = $this->dateTime($data['starts_at'] ?? null);
        $endsAt = $this->dateTime($data['ends_at'] ?? null);

        if ($startsAt === null || $endsAt === null || $endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => __('volunteering.errors.session_order')]);
        }

        $first = CarbonImmutable::parse($initiative->starts_on)->startOfDay();
        $last = $initiative->ends_on !== null ? CarbonImmutable::parse($initiative->ends_on)->endOfDay() : null;

        if ($startsAt->lessThan($first) || ($last !== null && $endsAt->greaterThan($last))) {
            throw ValidationException::withMessages(['starts_at' => __('volunteering.errors.session_outside')]);
        }

        return InitiativeSession::query()->create([
            'initiative_id' => $initiative->getKey(),
            'title' => $this->optionalText($data['title'] ?? null, 160),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => $this->optionalText($data['location'] ?? null, 255),
        ]);
    }

    public function removeSession(User $actor, InitiativeSession $session): void
    {
        $initiative = $session->initiative;

        if ($initiative === null) {
            throw VolunteeringException::because('not_allowed');
        }

        Gate::forUser($actor)->authorize('update', $initiative);

        $session->delete();
    }

    /**
     * @throws VolunteeringException
     */
    public function signUp(User $user, Initiative $initiative): InitiativeVolunteer
    {
        $existing = InitiativeVolunteer::query()
            ->where('initiative_id', $initiative->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if ($existing?->status === VolunteerStatus::Removed) {
            throw VolunteeringException::because('removed');
        }

        if (Gate::forUser($user)->denies('signUp', $initiative)) {
            throw VolunteeringException::because($initiative->slotsLeft() === 0 ? 'full' : 'not_allowed');
        }

        $volunteer = DB::transaction(function () use ($user, $initiative): InitiativeVolunteer {
            $locked = Initiative::withoutInstitutionScope()->whereKey($initiative->getKey())->lockForUpdate()->first();

            if ($locked === null || $locked->slotsLeft() === 0) {
                throw VolunteeringException::because('full');
            }

            return InitiativeVolunteer::query()->updateOrCreate(
                ['initiative_id' => $initiative->getKey(), 'user_id' => $user->getKey()],
                ['status' => VolunteerStatus::Active, 'joined_at' => now(), 'removed_by' => null],
            );
        });

        $supervisor = $initiative->supervisor;

        if ($supervisor !== null && ! $supervisor->is($user)) {
            $supervisor->notify(new VolunteerSignedUp($initiative, $user));
        }

        return $volunteer;
    }

    /**
     * @throws VolunteeringException
     */
    public function withdraw(User $user, Initiative $initiative): void
    {
        if (Gate::forUser($user)->denies('withdraw', $initiative)) {
            throw VolunteeringException::because('not_volunteer');
        }

        InitiativeVolunteer::query()
            ->where('initiative_id', $initiative->getKey())
            ->where('user_id', $user->getKey())
            ->update(['status' => VolunteerStatus::Withdrawn->value]);
    }

    /**
     * @throws VolunteeringException
     */
    public function removeVolunteer(User $actor, InitiativeVolunteer $volunteer): void
    {
        $initiative = $volunteer->initiative;

        if ($initiative === null) {
            throw VolunteeringException::because('not_allowed');
        }

        Gate::forUser($actor)->authorize('update', $initiative);

        if (! $volunteer->isActive()) {
            throw VolunteeringException::because('not_volunteer');
        }

        $volunteer->update(['status' => VolunteerStatus::Removed, 'removed_by' => $actor->getKey()]);
    }

    /**
     * The validated, sanitised initiative columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function attributes(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $startsOn = $this->date($data['starts_on'] ?? null);
        $endsOn = $this->date($data['ends_on'] ?? null);
        $status = $data['status'] ?? InitiativeStatus::Draft;
        $status = $status instanceof InitiativeStatus ? $status : InitiativeStatus::tryFrom((string) $status);
        $slots = $data['slots'] ?? null;

        $errors = [];

        if ($title === '' || mb_strlen($title) > 160) {
            $errors['title'] = __('volunteering.errors.title');
        }

        if ($startsOn === null) {
            $errors['starts_on'] = __('volunteering.errors.dates_order');
        } elseif ($endsOn !== null && $endsOn->lessThan($startsOn)) {
            $errors['ends_on'] = __('volunteering.errors.dates_order');
        }

        if ($status === null) {
            $errors['status'] = __('volunteering.errors.not_allowed');
        }

        if (filled($slots) && (! is_numeric($slots) || (int) $slots < 1)) {
            $errors['slots'] = __('volunteering.errors.slots');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'title' => $title,
            'description' => filled($data['description'] ?? null) ? $this->sanitizer->sanitize((string) $data['description']) : null,
            'location' => $this->optionalText($data['location'] ?? null, 255),
            'starts_on' => $startsOn?->toDateString(),
            'ends_on' => $endsOn?->toDateString(),
            'slots' => filled($slots) ? (int) $slots : null,
            'status' => $status,
        ];
    }

    /**
     * An active teacher of the institution, or null (no supervisor).
     *
     * @throws ValidationException
     */
    private function supervisorId(mixed $value, int $institutionId): ?int
    {
        if (blank($value)) {
            return null;
        }

        $exists = is_numeric($value) && User::withoutInstitutionScope()
            ->whereKey((int) $value)
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Teacher->value)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['supervisor_id' => __('volunteering.errors.supervisor')]);
        }

        return (int) $value;
    }

    /**
     * Active causes shared by everyone or local to the institution; anything else is dropped.
     *
     * @return list<int>
     */
    private function causeIds(mixed $ids, int $institutionId): array
    {
        $ids = array_values(array_filter(Arr::wrap($ids), is_numeric(...)));

        if ($ids === []) {
            return [];
        }

        return Cause::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->active()
            ->whereIn('id', array_map(intval(...), $ids))
            ->where(fn ($query) => $query->whereNull('institution_id')->orWhere('institution_id', $institutionId))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    private function optionalText(mixed $value, int $max): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : mb_substr($text, 0, $max);
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        return $this->dateTime($value)?->startOfDay();
    }

    private function dateTime(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
