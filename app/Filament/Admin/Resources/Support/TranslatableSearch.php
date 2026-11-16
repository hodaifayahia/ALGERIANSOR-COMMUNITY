<?php

namespace App\Filament\Admin\Resources\Support;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Case-insensitive search inside JSON translations (every supported language), portable across
 * SQLite, MySQL and PostgreSQL through the query grammar's JSON selectors.
 */
final class TranslatableSearch
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, array $columns, string $search): Builder
    {
        $term = '%'.mb_strtolower(trim($search)).'%';
        $grammar = $query->getQuery()->getGrammar();

        return $query->where(function (Builder $query) use ($columns, $grammar, $term): void {
            foreach ($columns as $column) {
                $qualifiedColumn = $query->qualifyColumn($column);

                foreach (Locale::values() as $locale) {
                    $query->orWhereRaw('lower('.$grammar->wrap("{$qualifiedColumn}->{$locale}").') like ?', [$term]);
                }
            }
        });
    }
}
