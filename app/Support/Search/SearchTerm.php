<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A validated search term (Phase 9 contract §6.1, ADR P9-A): trimmed, internal whitespace collapsed, between
 * `asr.search.min_length` and `asr.search.max_length` characters. `%`, `_` and `\` are matched literally: they are
 * escaped with `\` and every comparison declares that escape character (SQLite has no default one). User input only
 * ever travels in bindings; column names come from each source's whitelist and are checked again here.
 */
final readonly class SearchTerm
{
    private const string COLUMN_PATTERN = '/^[a-z_][a-z0-9_]*(\.[a-z_][a-z0-9_]*)?$/';

    private function __construct(private string $value) {}

    /**
     * The term, or null when it is empty, too short or too long (no query runs then).
     */
    public static function from(?string $raw): ?self
    {
        if ($raw === null) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/u', ' ', $raw));
        $length = mb_strlen($value);

        if ($length < self::minLength() || $length > self::maxLength()) {
            return null;
        }

        return new self($value);
    }

    public static function minLength(): int
    {
        return max(1, (int) config('asr.search.min_length', 2));
    }

    public static function maxLength(): int
    {
        return max(self::minLength(), (int) config('asr.search.max_length', 100));
    }

    public function value(): string
    {
        return $this->value;
    }

    /**
     * `%term%` with the LIKE wildcards and the escape character escaped.
     */
    public function likePattern(): string
    {
        return '%'.addcslashes($this->value, '%_\\').'%';
    }

    /**
     * Adds one grouped OR of `column like ? escape '\'` over the given columns.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns  qualified, whitelisted column names (constants of the source)
     * @return Builder<TModel>
     */
    public function apply(Builder $query, array $columns): Builder
    {
        if ($columns === []) {
            throw new InvalidArgumentException('A search needs at least one column.');
        }

        foreach ($columns as $column) {
            if (preg_match(self::COLUMN_PATTERN, $column) !== 1) {
                throw new InvalidArgumentException("Invalid search column [{$column}].");
            }
        }

        $pattern = $this->likePattern();
        $escape = self::escapeLiteral($query);

        return $query->where(function (Builder $group) use ($columns, $pattern, $escape): void {
            foreach ($columns as $column) {
                $group->orWhereRaw("{$column} like ? escape {$escape}", [$pattern]);
            }
        });
    }

    /**
     * The SQL literal of a single backslash: MySQL and MariaDB treat `\` inside string literals as an escape
     * (unless NO_BACKSLASH_ESCAPES), the other drivers read it as is.
     *
     * @param  Builder<covariant Model>  $query
     */
    private static function escapeLiteral(Builder $query): string
    {
        return in_array($query->getModel()->getConnection()->getDriverName(), ['mysql', 'mariadb'], true) ? "'\\\\'" : "'\\'";
    }
}
