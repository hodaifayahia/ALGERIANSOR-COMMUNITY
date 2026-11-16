<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Support\Institutions\CurrentInstitution;
use Database\Seeders\Support\SeedData;
use Illuminate\Database\Seeder;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Keeps the primary institution (the University of Ghardaïa, inserted by the migration that creates the table)
 * complete: creates it when missing and fills blank names only. Registration fields and administrators' edits are
 * never overwritten. Idempotent.
 */
class InstitutionSeeder extends Seeder
{
    /**
     * @var array{name: array<string, string>, short_name: array<string, string>, city: array<string, string>}
     */
    public const array PRIMARY = [
        'name' => ['ar' => 'جامعة غرداية', 'fr' => 'Université de Ghardaïa', 'en' => 'University of Ghardaïa'],
        'short_name' => ['ar' => 'جامعة غرداية', 'fr' => 'Univ. Ghardaïa', 'en' => 'Univ. of Ghardaïa'],
        'city' => ['ar' => 'غرداية', 'fr' => 'Ghardaïa', 'en' => 'Ghardaïa'],
    ];

    public function run(): void
    {
        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            CurrentInstitution::instance()->runUnrestricted(function (): void {
                $institution = Institution::withoutGlobalScopes()->firstOrNew(['code' => Institution::PRIMARY_CODE]);

                if (! $institution->exists) {
                    $institution->fill([
                        'slug' => 'universite-de-ghardaia',
                        'email_domains' => ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'],
                        'sort_order' => 1,
                    ]);
                }

                foreach (self::PRIMARY as $attribute => $translations) {
                    $missing = array_filter(
                        $translations,
                        fn (string $value, string $locale): bool => blank($institution->getTranslation($attribute, $locale, false)),
                        ARRAY_FILTER_USE_BOTH,
                    );

                    if ($missing !== []) {
                        SeedData::fillTranslations(
                            $institution,
                            $attribute,
                            array_merge(array_filter((array) $institution->getTranslations($attribute), fn (mixed $value): bool => filled($value)), $missing),
                        );
                    }
                }

                if ($institution->isDirty() || ! $institution->exists) {
                    $institution->save();
                }
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }
    }
}
