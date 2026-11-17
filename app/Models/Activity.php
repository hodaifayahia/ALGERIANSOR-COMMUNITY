<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use App\Providers\SettingsServiceProvider;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * Audit trail entry (config `activitylog.activity_model`). Global scopes are per class, so the application always
 * queries this class, never the Spatie base model (a Core test greps app/ for it).
 *
 * `institution_id` is set on create by a fixed rule (contract D10, ADR-041):
 * 1. subject uses BelongsToInstitution → the subject's institution (null for shared causes, institution-less users);
 * 2. subject is an Institution → its id;
 * 3. any other subject (organisations, partner applications, roles, PlatformLevel public-site models…) → null,
 *    whatever the actor's view;
 * 4. no subject: settings entries and the platform logs of `asr.activity.platform_logs` (Phase 3, ADR P3-L) → null;
 *    otherwise the member's institution in member mode, else null.
 *
 * Institution administrators see only their institution's entries; null entries are national-only.
 *
 * @property int|null $institution_id
 */
class Activity extends BaseActivity
{
    protected static function booted(): void
    {
        static::addGlobalScope(new InstitutionScope);

        static::creating(function (Activity $activity): void {
            $activity->setAttribute('institution_id', $activity->resolveInstitutionId());
        });
    }

    /**
     * The actor, whatever their institution (D19): showing who acted is an audit need, not a leak. MorphTo buffers
     * the call and replays it on each eager query.
     *
     * @return MorphTo<Model, $this>
     */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScope(InstitutionScope::class);
    }

    protected function resolveInstitutionId(): ?int
    {
        $subject = $this->relationLoaded('subject') ? $this->getRelation('subject') : null;
        $subjectClass = $subject instanceof Model
            ? $subject::class
            : ($this->subject_type !== null ? (Relation::getMorphedModel($this->subject_type) ?? $this->subject_type) : null);

        if ($subjectClass !== null && class_exists($subjectClass)) {
            if (is_a($subjectClass, PlatformLevel::class, true)) {
                return null;
            }

            if (is_a($subjectClass, Institution::class, true)) {
                return $this->existingInstitutionId($subject);
            }

            if (in_array(BelongsToInstitution::class, class_uses_recursive($subjectClass), true)) {
                $institutionId = $subject instanceof Model
                    ? $subject->getAttribute('institution_id')
                    : $this->subjectInstitutionId($subjectClass);

                return $institutionId !== null ? (int) $institutionId : null;
            }

            return null;
        }

        if ($this->log_name === SettingsServiceProvider::ACTIVITY_LOG
            || in_array($this->log_name, (array) config('asr.activity.platform_logs', []), true)) {
            return null;
        }

        $current = CurrentInstitution::instance();

        return $current->fencesWrites() && $current->mode() === InstitutionMode::Member ? $current->id() : null;
    }

    /**
     * Rule 2 of D10, for an institution that still exists. Spatie writes the `deleted` entry after the row is gone,
     * and `activity_log.institution_id` references `institutions` (null on delete), so a deleted institution's
     * entry gets null: the same value the foreign key would leave once the row is deleted.
     */
    protected function existingInstitutionId(?Model $subject): ?int
    {
        if ($subject instanceof Model) {
            return $subject->exists && $subject->getKey() !== null ? (int) $subject->getKey() : null;
        }

        if ($this->subject_id === null) {
            return null;
        }

        $exists = Institution::query()->withoutGlobalScopes()->whereKey($this->subject_id)->exists();

        return $exists ? (int) $this->subject_id : null;
    }

    /**
     * The institution of a subject that is not loaded (looked up without any scope: deleted or foreign rows count).
     *
     * @param  class-string  $subjectClass
     */
    protected function subjectInstitutionId(string $subjectClass): mixed
    {
        if ($this->subject_id === null || ! is_a($subjectClass, Model::class, true)) {
            return null;
        }

        return $subjectClass::query()->withoutGlobalScopes()->whereKey($this->subject_id)->value('institution_id');
    }
}
