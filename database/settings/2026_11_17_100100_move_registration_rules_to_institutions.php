<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The registration rules moved to the institutions (ADR-043, contract §3.9): the migration that creates the
 * `institutions` table (2026_11_17_100000, sorted before this file) copied these four values into the primary
 * institution, so they are removed from the platform settings. Only `registration.registration_open` stays
 * (platform-wide kill switch, App\Settings\RegistrationSettings).
 */
return new class extends SettingsMigration
{
    /**
     * @var list<string>
     */
    private const array MOVED_PROPERTIES = [
        'registration.restrict_email_domains',
        'registration.allowed_email_domains',
        'registration.teachers_require_approval',
        'registration.staff_require_approval',
    ];

    public function up(): void
    {
        foreach (self::MOVED_PROPERTIES as $property) {
            $this->migrator->deleteIfExists($property);
        }
    }

    /**
     * Restores the four properties with the primary institution's current values (the Phase 1 defaults when the
     * institutions table is already gone), so the Phase 1 RegistrationSettings class can load them again.
     */
    public function down(): void
    {
        $primary = Schema::hasTable('institutions') ? DB::table('institutions')->where('code', 'UGHARDAIA')->first() : null;
        $domains = is_object($primary) && is_string($primary->email_domains) ? json_decode($primary->email_domains, true) : null;

        $values = [
            'registration.restrict_email_domains' => is_object($primary) ? (bool) $primary->restrict_email_domains : false,
            'registration.allowed_email_domains' => is_array($domains) ? array_values($domains) : ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'],
            'registration.teachers_require_approval' => is_object($primary) ? (bool) $primary->teachers_require_approval : true,
            'registration.staff_require_approval' => is_object($primary) ? (bool) $primary->staff_require_approval : false,
        ];

        foreach ($values as $property => $value) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $value);
            }
        }
    }
};
