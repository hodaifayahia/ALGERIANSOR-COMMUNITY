<?php

namespace App\Models\Scopes;

use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Row-level institution scoping (ADR-041, contract D1/D18): unrestricted → no filter; member or national mode → the
 * current institution's rows (plus shared rows with a null institution when `includesShared`); closed → nothing
 * (or only shared rows). The column is always qualified, so joins (MemberStatistics) stay unambiguous.
 *
 * Removed with `withoutGlobalScope(InstitutionScope::class)` (or the models' `withoutInstitutionScope()`), always
 * deliberately and with a PHPDoc line explaining why.
 *
 * @implements Scope<Model>
 */
class InstitutionScope implements Scope
{
    public function __construct(
        public readonly string $column = 'institution_id',
        public readonly bool $includesShared = false,
    ) {}

    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $current = CurrentInstitution::instance();
        $column = $model->qualifyColumn($this->column);

        switch ($current->mode()) {
            case InstitutionMode::Unrestricted:
                return;
            case InstitutionMode::Member:
            case InstitutionMode::National:
                $id = $current->id();

                if ($this->includesShared) {
                    $builder->where(fn (Builder $query) => $query->where($column, $id)->orWhereNull($column));
                } else {
                    $builder->where($column, $id);
                }

                return;
            case InstitutionMode::Closed:
                if ($this->includesShared) {
                    $builder->whereNull($column);
                } else {
                    $builder->whereRaw('0 = 1');
                }

                return;
        }
    }
}
