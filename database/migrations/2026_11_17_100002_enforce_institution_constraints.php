<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-institution uniqueness (contract D6): faculties and departments must belong to an institution, and their
 * codes and slugs, like student and employee numbers, are unique inside one institution only. NULL codes and
 * numbers may repeat, as before. users.email, causes.slug and causes.sdg_number stay globally unique.
 *
 * The NOT NULL change keeps the foreign key untouched (no constrained() in the change call): MySQL 8.4 allows it for
 * an unchanged type with a RESTRICT key; SQLite rebuilds the table with foreign keys toggled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable(false)->change();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable(false)->change();
        });

        Schema::table('faculties', function (Blueprint $table) {
            $table->dropUnique('faculties_code_unique');
            $table->dropUnique('faculties_slug_unique');
            $table->unique(['institution_id', 'code']);
            $table->unique(['institution_id', 'slug']);
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique('departments_code_unique');
            $table->dropUnique('departments_slug_unique');
            $table->unique(['institution_id', 'code']);
            $table->unique(['institution_id', 'slug']);
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropUnique('user_profiles_student_id_unique');
            $table->dropUnique('user_profiles_employee_id_unique');
            $table->unique(['institution_id', 'student_id']);
            $table->unique(['institution_id', 'employee_id']);
        });
    }

    /**
     * Restores the global unique indexes, so it requires data that is unique platform-wide: it fails on the demo
     * data, whose second institution reuses the faculty codes FST and FSECG.
     */
    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropUnique(['institution_id', 'student_id']);
            $table->dropUnique(['institution_id', 'employee_id']);
            $table->unique('student_id');
            $table->unique('employee_id');
        });

        // MySQL backs the institution_id foreign key with one of the composite indexes: give it its own index first.
        foreach (['departments', 'faculties'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index('institution_id');
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['institution_id', 'code']);
                $table->dropUnique(['institution_id', 'slug']);
                $table->unique('code');
                $table->unique('slug');
            });
        }

        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->change();
        });

        Schema::table('faculties', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->change();
        });
    }
};
