<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Support\Institutions\CurrentInstitution;
use Database\Seeders\Support\SeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Faculties and departments of the University of Ghardaïa, the primary institution (database/data/faculties.json).
 *
 * Idempotent: faculties are matched by (institution, code), departments by (institution, derived code
 * `<FACULTY>-<NN>`, position in the dataset). Slugs are generated once (from the French name) and never change.
 */
class FacultySeeder extends Seeder
{
    /**
     * Short names used when the dataset has none (the faculty name without "Faculty of").
     *
     * @var array<string, array{ar: string, fr: string, en: string}>
     */
    private const array SHORT_NAMES = [
        'FST' => ['ar' => 'العلوم والتكنولوجيا', 'fr' => 'Sciences et technologie', 'en' => 'Science & Technology'],
        'FSNV' => ['ar' => 'علوم الطبيعة والحياة وعلوم الأرض', 'fr' => 'Sciences de la nature, de la vie et de la terre', 'en' => 'Natural, Life & Earth Sciences'],
        'FSECG' => ['ar' => 'العلوم الاقتصادية والتجارية وعلوم التسيير', 'fr' => 'Sciences économiques, commerciales et de gestion', 'en' => 'Economics, Commerce & Management'],
        'FLL' => ['ar' => 'الآداب واللغات', 'fr' => 'Lettres et langues', 'en' => 'Literature & Languages'],
        'FSSH' => ['ar' => 'العلوم الاجتماعية والإنسانية', 'fr' => 'Sciences sociales et humaines', 'en' => 'Social Sciences & Humanities'],
        'FDSP' => ['ar' => 'الحقوق والعلوم السياسية', 'fr' => 'Droit et sciences politiques', 'en' => 'Law & Political Science'],
    ];

    public function run(): void
    {
        $dataset = SeedData::load('faculties.json');
        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            CurrentInstitution::instance()->runUnrestricted(function () use ($dataset): void {
                $institutionId = Institution::primaryId();

                DB::transaction(function () use ($dataset, $institutionId): void {
                    foreach (SeedData::list($dataset['faculties'] ?? null) as $position => $facultyData) {
                        $this->seedFaculty($facultyData, $position + 1, $institutionId);
                    }
                });
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function seedFaculty(array $data, int $sortOrder, int $institutionId): void
    {
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = SeedData::translations($data['name'] ?? null);

        if ($code === '' || ! isset($name['ar'])) {
            return;
        }

        $faculty = Faculty::query()->firstOrNew(['institution_id' => $institutionId, 'code' => $code]);
        SeedData::fillTranslations($faculty, 'name', $name);
        SeedData::fillTranslations(
            $faculty,
            'short_name',
            SeedData::translations($data['short_name'] ?? null) ?: (self::SHORT_NAMES[$code] ?? []),
        );
        SeedData::fillTranslations($faculty, 'description', SeedData::translations($data['description'] ?? null));
        $faculty->fill([
            'sort_order' => $sortOrder,
            'is_active' => true,
        ])->save();

        foreach (SeedData::list($data['departments'] ?? null) as $position => $departmentData) {
            $departmentName = SeedData::translations($departmentData['name'] ?? null);

            if (! isset($departmentName['ar'])) {
                continue;
            }

            $departmentCode = strtoupper(trim((string) ($departmentData['code'] ?? '')))
                ?: sprintf('%s-%02d', $code, $position + 1);

            $department = Department::query()->firstOrNew(['institution_id' => $institutionId, 'code' => $departmentCode]);
            SeedData::fillTranslations($department, 'name', $departmentName);
            $department->fill([
                'faculty_id' => $faculty->getKey(),
                'sort_order' => $position + 1,
                'is_active' => true,
            ])->save();
        }
    }
}
