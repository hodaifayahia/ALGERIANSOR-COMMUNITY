<?php

use Illuminate\Support\Facades\Schema;

/*
 * Migration 900003 (Phase 9 contract §7.4): the hot-spot indexes, created only when missing, rolled back without
 * touching indexes that existed before.
 */

it('adds the missing hot-spot indexes and rolls back only its own', function (): void {
    $migration = require database_path('migrations/2026_11_23_900003_add_performance_indexes.php');

    $covered = [
        'event_registrations' => ['user_id', 'checked_in_at'],
        'volunteer_hours' => ['institution_id', 'status'],
        'point_entries' => ['institution_id', 'created_at'],
        'certificates' => ['institution_id', 'revoked_at'],
        'notifications' => ['notifiable_type', 'notifiable_id', 'read_at'],
    ];

    foreach ($covered as $table => $columns) {
        expect(Schema::hasIndex($table, $columns))->toBeTrue($table);
    }

    expect(Schema::hasIndex('point_entries', 'point_entries_institution_created_p9_index'))->toBeFalse();

    $migration->down();

    foreach (['event_registrations', 'volunteer_hours', 'certificates', 'notifications'] as $table) {
        expect(Schema::hasIndex($table, $covered[$table]))->toBeFalse($table);
    }

    expect(Schema::hasIndex('point_entries', $covered['point_entries']))->toBeTrue();

    $migration->up();
    $migration->up();

    foreach ($covered as $table => $columns) {
        expect(Schema::hasIndex($table, $columns))->toBeTrue($table);
    }
});
