<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plain indexes for the institution-bounded database search and its ordering (Phase 9 contract §3, ADR P9-A).
 * `LIKE '%term%'` cannot use them for matching; they narrow each search to the institution of the view. Each index is
 * created only when the same columns are not indexed yet, so re-runs are safe.
 */
return new class extends Migration
{
    /**
     * Table => indexed columns.
     *
     * @var array<string, list<string>>
     */
    private const array INDEXES = [
        'spaces' => ['institution_id', 'name'],
        'posts' => ['institution_id', 'title'],
        'events' => ['institution_id', 'title'],
        'initiatives' => ['institution_id', 'title'],
        'projects' => ['institution_id', 'title'],
        'announcements' => ['institution_id', 'title'],
        'talent_profiles' => ['institution_id', 'headline'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            if (Schema::hasIndex($table, $columns)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                $blueprint->index($columns, self::indexName($table, $columns));
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            if (! Schema::hasIndex($table, self::indexName($table, $columns))) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                $blueprint->dropIndex(self::indexName($table, $columns));
            });
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private static function indexName(string $table, array $columns): string
    {
        return $table.'_'.implode('_', $columns).'_search_index';
    }
};
