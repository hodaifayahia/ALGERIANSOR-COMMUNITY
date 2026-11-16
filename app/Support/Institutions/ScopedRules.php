<?php

namespace App\Support\Institutions;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules limited to one institution. `exists` and `unique` are database rules: the Eloquent
 * InstitutionScope never applies to them, so institution-scoped validation must use these helpers.
 */
final class ScopedRules
{
    /**
     * The value exists in the table among the institution's rows.
     */
    public static function exists(string $table, int $institutionId, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('institution_id', $institutionId);
    }

    /**
     * The value is unique among the institution's rows.
     */
    public static function unique(string $table, int $institutionId, string $column): Unique
    {
        return Rule::unique($table, $column)->where('institution_id', $institutionId);
    }

    /**
     * The value exists among the shared rows (null institution) or the institution's rows (causes).
     */
    public static function existsSharedOr(string $table, int $institutionId, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where(
            fn (Builder $query) => $query->whereNull('institution_id')->orWhere('institution_id', $institutionId)
        );
    }
}
