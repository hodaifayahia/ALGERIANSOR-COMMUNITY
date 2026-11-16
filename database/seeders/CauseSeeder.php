<?php

namespace Database\Seeders;

use App\Models\Cause;
use Database\Seeders\Support\SeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * The 17 UN Sustainable Development Goals (official colours) and the local causes of Ghardaïa
 * (database/data/causes.json), each with a Heroicon. Idempotent (matched by slug).
 * Local causes are listed first, then the SDGs in goal order.
 */
class CauseSeeder extends Seeder
{
    /**
     * Heroicon enum case per SDG number.
     *
     * @var array<int, string>
     */
    public const array SDG_ICONS = [
        1 => 'OutlinedHomeModern',
        2 => 'OutlinedShoppingBag',
        3 => 'OutlinedHeart',
        4 => 'OutlinedBookOpen',
        5 => 'OutlinedUsers',
        6 => 'OutlinedBeaker',
        7 => 'OutlinedBolt',
        8 => 'OutlinedArrowTrendingUp',
        9 => 'OutlinedCube',
        10 => 'OutlinedEquals',
        11 => 'OutlinedBuildingOffice2',
        12 => 'OutlinedArrowPath',
        13 => 'OutlinedGlobeEuropeAfrica',
        14 => 'OutlinedLifebuoy',
        15 => 'OutlinedBugAnt',
        16 => 'OutlinedScale',
        17 => 'OutlinedLink',
    ];

    /**
     * Heroicon enum case per local cause slug.
     *
     * @var array<string, string>
     */
    public const array LOCAL_ICONS = [
        'oasis-palm-grove-preservation' => 'OutlinedSun',
        'water-sharing-conservation' => 'OutlinedArrowsRightLeft',
        'mzab-heritage-ksour' => 'OutlinedBuildingLibrary',
        'desertification-sand-encroachment' => 'OutlinedSparkles',
        'digital-inclusion' => 'OutlinedComputerDesktop',
        'twiza-social-solidarity' => 'OutlinedHandRaised',
    ];

    public const string DEFAULT_LOCAL_ICON = 'OutlinedMapPin';

    /** SDGs are sorted after the local causes: sort_order = offset + goal number. */
    public const int SDG_SORT_OFFSET = 100;

    public function run(): void
    {
        $dataset = SeedData::load('causes.json');
        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            DB::transaction(function () use ($dataset): void {
                foreach (SeedData::list($dataset['local'] ?? null) as $position => $cause) {
                    $this->seedLocalCause($cause, $position + 1);
                }

                foreach (SeedData::list($dataset['sdgs'] ?? null) as $sdg) {
                    $this->seedSdg($sdg);
                }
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
    protected function seedSdg(array $data): void
    {
        $number = (int) ($data['number'] ?? 0);
        $name = SeedData::translations($data['name'] ?? null);

        if ($number < 1 || ! isset($name['ar'])) {
            return;
        }

        $slug = trim((string) ($data['slug'] ?? '')) ?: 'sdg-'.$number;

        $cause = Cause::query()->where('sdg_number', $number)->first()
            ?? Cause::query()->firstOrNew(['slug' => $slug]);

        SeedData::fillTranslations($cause, 'name', $name);
        SeedData::fillTranslations($cause, 'short_name', SeedData::translations($data['short_name'] ?? null));
        SeedData::fillTranslations($cause, 'description', SeedData::translations($data['description'] ?? null));
        $cause->fill([
            'slug' => $slug,
            'sdg_number' => $number,
            'color' => strtoupper((string) ($data['color'] ?? '#0E7C86')),
            'icon' => self::SDG_ICONS[$number] ?? self::DEFAULT_LOCAL_ICON,
            'sort_order' => self::SDG_SORT_OFFSET + $number,
            'is_active' => true,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function seedLocalCause(array $data, int $sortOrder): void
    {
        $slug = trim((string) ($data['slug'] ?? ''));
        $name = SeedData::translations($data['name'] ?? null);

        if ($slug === '' || ! isset($name['ar'])) {
            return;
        }

        $cause = Cause::query()->firstOrNew(['slug' => $slug]);
        SeedData::fillTranslations($cause, 'name', $name);
        SeedData::fillTranslations($cause, 'short_name', SeedData::translations($data['short_name'] ?? null));
        SeedData::fillTranslations($cause, 'description', SeedData::translations($data['description'] ?? null));
        $cause->fill([
            'sdg_number' => null,
            'color' => strtoupper((string) ($data['color'] ?? '#0E7C86')),
            'icon' => self::LOCAL_ICONS[$slug] ?? self::DEFAULT_LOCAL_ICON,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ])->save();
    }
}
