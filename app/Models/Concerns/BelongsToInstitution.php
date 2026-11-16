<?php

namespace App\Models\Concerns;

use App\Models\Institution;
use App\Models\Scopes\InstitutionScope;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Institution-scoped model (ADR-041, contract §4.1): adds the global InstitutionScope, fills `institution_id` on
 * create from CurrentInstitution::idForWrites() and fences writes in member and closed modes (a row of another
 * institution can neither be created nor moved there). National-view and unrestricted code may move records.
 *
 * Code that must create an institution-less row while a national admin is switched (partner users, national
 * admins) runs inside CurrentInstitution::runUnrestricted().
 *
 * List this trait before HasSlug in a model's `use` statement, so `institution_id` is set before the slug's
 * per-institution uniqueness check (creating listeners run in boot order).
 *
 * @phpstan-require-extends Model
 *
 * @property int|null $institution_id
 * @property-read Institution|null $institution
 */
trait BelongsToInstitution
{
    public static function bootBelongsToInstitution(): void
    {
        static::addGlobalScope(new InstitutionScope(includesShared: static::institutionScopeIncludesShared()));

        static::creating(function (Model $model): void {
            $current = CurrentInstitution::instance();

            if ($model->getAttribute('institution_id') === null) {
                $model->setAttribute('institution_id', $current->idForWrites());
            }

            $institutionId = $model->getAttribute('institution_id');

            if ($current->fencesWrites() && $institutionId !== null && (int) $institutionId !== $current->id()) {
                throw new AuthorizationException(__('asr.access.other_institution'));
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('institution_id') && CurrentInstitution::instance()->fencesWrites()) {
                throw new AuthorizationException(__('asr.access.other_institution'));
            }
        });
    }

    /**
     * Whether rows with a null institution (shared rows) are visible to every institution. Causes say yes.
     */
    public static function institutionScopeIncludesShared(): bool
    {
        return false;
    }

    /**
     * The institution, loaded without its scope: showing one's own institution name is never a leak.
     *
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * A query without the institution scope, for deliberate cross-institution work (national counts, consistency
     * look-ups, console commands). Explain why in a PHPDoc line at every call site.
     *
     * @return Builder<static>
     */
    public static function withoutInstitutionScope(): Builder
    {
        return static::query()->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forInstitution(Builder $query, Institution|int $institution): void
    {
        $query->where(
            $query->qualifyColumn('institution_id'),
            $institution instanceof Institution ? $institution->getKey() : $institution,
        );
    }

    public function belongsToInstitution(Institution|int|null $institution): bool
    {
        $institutionId = $institution instanceof Institution ? (int) $institution->getKey() : $institution;
        $own = $this->getAttribute('institution_id');

        return $institutionId === null ? $own === null : ($own !== null && (int) $own === $institutionId);
    }
}
