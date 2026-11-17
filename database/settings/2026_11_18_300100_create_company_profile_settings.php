<?php

use App\Models\Institution;
use App\Support\PublicSite\CompanyProfileManifest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Company profile of the public site (Phase 3 contract §2.6), seeded from the owner-approved manifest
 * (CompanyProfileManifest::defaults(), rule P3-E: placeholders verbatim, typed fields null). The lead faculty is the
 * primary institution's faculty whose code the manifest names (looked up without scopes), when it already exists;
 * PublicSiteSeeder fills it on a fresh install, where faculties are seeded after the migrations.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = CompanyProfileManifest::defaults();
        $defaults['university_lead_faculty_id'] = $this->leadFacultyId();

        $this->migrator->inGroup('company_profile', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $property => $value) {
                if (! $this->migrator->exists('company_profile.'.$property)) {
                    $blueprint->add($property, $value);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys(CompanyProfileManifest::defaults()) as $property) {
            $this->migrator->deleteIfExists('company_profile.'.$property);
        }
    }

    private function leadFacultyId(): ?int
    {
        $code = CompanyProfileManifest::leadFacultyCode();

        if ($code === null || ! Schema::hasTable('faculties') || ! Schema::hasTable('institutions')) {
            return null;
        }

        $institutionId = DB::table('institutions')->where('code', Institution::PRIMARY_CODE)->value('id');

        if ($institutionId === null) {
            return null;
        }

        $facultyId = DB::table('faculties')
            ->where('institution_id', $institutionId)
            ->where('code', $code)
            ->value('id');

        return $facultyId !== null ? (int) $facultyId : null;
    }
};
