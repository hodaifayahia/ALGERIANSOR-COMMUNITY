<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tags audit entries with an institution (contract D10, App\Models\Activity) and backfills the entries about
 * faculties, departments, users and causes with their subject's institution (one UPDATE per type, query builder;
 * shared causes and institution-less users stay null). The composite index serves the filtered, date-sorted list.
 *
 * The table is `activity_log` (the name used by the Phase 1 migration; spatie/laravel-activitylog 5 has no
 * `table_name` config key).
 */
return new class extends Migration
{
    private const string TABLE = 'activity_log';

    /**
     * Morph class (class name, no morph map) => table of the institution-scoped subjects.
     *
     * @var array<string, string>
     */
    private const array SUBJECT_TABLES = [
        'App\\Models\\Faculty' => 'faculties',
        'App\\Models\\Department' => 'departments',
        'App\\Models\\User' => 'users',
        'App\\Models\\Cause' => 'causes',
    ];

    public function up(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->index(['institution_id', 'created_at']);
        });

        foreach (self::SUBJECT_TABLES as $morphClass => $subjectTable) {
            $institutions = DB::table($subjectTable)
                ->whereNotNull('institution_id')
                ->whereIn('id', DB::table(self::TABLE)->where('subject_type', $morphClass)->select('subject_id'))
                ->pluck('institution_id', 'id');

            foreach ($institutions->groupBy(fn (mixed $institutionId): int => (int) $institutionId, preserveKeys: true) as $institutionId => $subjects) {
                foreach ($subjects->keys()->chunk(500) as $subjectIds) {
                    DB::table(self::TABLE)
                        ->where('subject_type', $morphClass)
                        ->whereIn('subject_id', $subjectIds->all())
                        ->update(['institution_id' => $institutionId]);
                }
            }
        }
    }

    public function down(): void
    {
        // MySQL uses the composite index for the foreign key: drop the key first.
        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->dropForeign(['institution_id']);
            $table->dropIndex(['institution_id', 'created_at']);
            $table->dropColumn('institution_id');
        });
    }
};
