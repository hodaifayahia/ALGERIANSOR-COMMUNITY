<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `institution_id` to the academic tables and backfills the primary institution (query builder only):
 * every faculty and department, the local causes (SDGs stay shared), and every user and profile except the
 * national administrators (admin role), who stay institution-less (contract D17).
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const array TABLES = ['faculties', 'departments', 'users', 'user_profiles', 'causes'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->restrictOnDelete();

                if ($tableName === 'users') {
                    $table->index(['institution_id', 'status']);
                }

                if ($tableName === 'user_profiles') {
                    $table->index(['institution_id', 'member_type']);
                }
            });
        }

        $this->backfill();
    }

    /**
     * Gives every faculty, department and local cause, and every user and profile except the national administrators,
     * the primary institution. Public so the backfill can be tested (InstitutionModelTest).
     */
    public function backfill(): void
    {
        $primaryId = DB::table('institutions')->where('code', 'UGHARDAIA')->value('id');

        if ($primaryId === null) {
            return;
        }

        DB::table('faculties')->update(['institution_id' => $primaryId]);
        DB::table('departments')->update(['institution_id' => $primaryId]);
        DB::table('causes')->whereNull('sdg_number')->update(['institution_id' => $primaryId]);

        // Relation::getMorphAlias() returns the class name when no morph map is set (a class string, no model instance).
        $adminIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'admin')
            ->where('model_has_roles.model_type', Relation::getMorphAlias(User::class))
            ->pluck('model_has_roles.model_id');

        DB::table('users')->whereNotIn('id', $adminIds)->update(['institution_id' => $primaryId]);
        DB::table('user_profiles')->whereNotIn('user_id', $adminIds)->update(['institution_id' => $primaryId]);
    }

    public function down(): void
    {
        // MySQL may use a composite index for the foreign key: drop the key before the indexes.
        foreach (array_reverse(self::TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropForeign(['institution_id']);

                if ($tableName === 'users') {
                    $table->dropIndex(['institution_id', 'status']);
                }

                if ($tableName === 'user_profiles') {
                    $table->dropIndex(['institution_id', 'member_type']);
                }

                $table->dropColumn('institution_id');
            });
        }
    }
};
