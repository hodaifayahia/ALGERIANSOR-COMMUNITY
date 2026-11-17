<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes found in the N+1 / slow-query pass of Phase 9 (contract §7.4): a member's attendance (points, profile),
 * the hours review queue and the certificate lists per institution, and a member's unread notifications (bell, API).
 * Each index is created only when no index already covers the same columns, and has its own name so `down()` drops
 * only what `up()` created (`point_entries (institution_id, created_at)` already exists: not repeated).
 */
return new class extends Migration
{
    /**
     * @var array<string, array{0: string, 1: list<string>}>
     */
    private const array INDEXES = [
        'event_registrations_user_checked_in_p9_index' => ['event_registrations', ['user_id', 'checked_in_at']],
        'volunteer_hours_institution_status_p9_index' => ['volunteer_hours', ['institution_id', 'status']],
        'point_entries_institution_created_p9_index' => ['point_entries', ['institution_id', 'created_at']],
        'certificates_institution_revoked_p9_index' => ['certificates', ['institution_id', 'revoked_at']],
        'notifications_notifiable_read_p9_index' => ['notifications', ['notifiable_type', 'notifiable_id', 'read_at']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => [$table, $columns]) {
            if (Schema::hasIndex($table, $columns)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                $blueprint->index($columns, $name);
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $name => [$table]) {
            if (! Schema::hasIndex($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($name): void {
                $blueprint->dropIndex($name);
            });
        }
    }
};
