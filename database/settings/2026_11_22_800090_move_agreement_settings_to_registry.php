<?php

use App\Models\Agreement;
use App\Support\Partners\AgreementRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * ADR-062 obligation (Phase 8 contract P8-E): the ASR agreement moves from the `company_profile.agreement_*` settings to
 * the agreements registry. Runs after the agreements table (settings and database migrations are ordered together:
 * the spatie provider registers database/settings with loadMigrationsFrom()).
 *
 * The stored values become one primary agreement when a title exists in any locale and the values are not the
 * untouched manifest defaults: on a fresh install those defaults are written by PublicSiteSeeder
 * (AgreementRegistry::ensurePrimaryFromManifest()), so a migrated database and a seeded one hold the same row. Every
 * `agreement_*` property is then deleted. down() is a no-op: the registry is the source of truth from now on and the
 * properties no longer exist on CompanyProfileSettings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $values = $this->storedValues();

        if ($values !== [] && Schema::hasTable('agreements') && ! $this->isUntouched($values)) {
            $attributes = AgreementRegistry::profileAttributes($values);

            if ($attributes !== null && ! Agreement::withTrashed()->where('is_primary', true)->exists()) {
                activity()->withoutLogging(fn (): Agreement => Agreement::query()->create([...$attributes, 'is_primary' => true]));
            }
        }

        foreach (array_keys(AgreementRegistry::PROFILE_COLUMNS) as $property) {
            $this->migrator->deleteIfExists('company_profile.'.$property);
        }
    }

    public function down(): void
    {
        // No-op (contract P8-E): the agreement stays in the registry.
    }

    /**
     * The stored `agreement_*` values (JSON payloads of the settings table), by property.
     *
     * @return array<string, mixed>
     */
    private function storedValues(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        $values = [];

        $rows = DB::table('settings')
            ->where('group', 'company_profile')
            ->whereIn('name', array_keys(AgreementRegistry::PROFILE_COLUMNS))
            ->get(['name', 'payload']);

        foreach ($rows as $row) {
            $values[(string) $row->name] = json_decode((string) $row->payload, true);
        }

        return $values;
    }

    /**
     * Whether every stored value still equals the manifest default (whatever the order of the keys).
     *
     * @param  array<string, mixed>  $values
     */
    private function isUntouched(array $values): bool
    {
        $defaults = json_decode((string) json_encode(AgreementRegistry::manifestValues()), true);

        foreach (AgreementRegistry::PROFILE_COLUMNS as $property => $column) {
            if (($values[$property] ?? null) != ($defaults[$property] ?? null)) {
                return false;
            }
        }

        return true;
    }
};
