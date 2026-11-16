<?php

namespace Database\Factories\Support;

use App\Enums\AcademicLevel;
use Faker\Generator;
use Illuminate\Support\Str;
use JsonException;

/**
 * Realistic Algerian demo identities shared by the factories and the demo seeder:
 * Arabic + Latin names (database/data/names.json), university e-mails, Algerian mobiles,
 * student/employee ids and the curated Arabic skills list (database/data/skills.json).
 */
final class DemoData
{
    public const string EMAIL_DOMAIN = 'univ-ghardaia.dz';

    /** Ghardaïa's wilaya code, embedded in student ids (YYYY47NNNNNN). */
    public const string WILAYA_CODE = '47';

    /**
     * Full names of real public or press-named people that person() never returns
     * (database/data/names.json, `_meta.notes` item 5), compared ignoring case, accents, spaces and hyphens.
     *
     * @var list<string>
     */
    public const array BLOCKED_FULL_NAMES = [
        'Lakhdar Brahimi',
        'Mustapha Cherif',
        'Abderrahmane Bakelli',
        'Brahim Bahaz',
        'Ahmed Baba Ammi',
        'Mohamed Baba Ammi',
        'Djamila Daddi Addoun',
    ];

    /**
     * Mobile prefixes of the three Algerian operators (05 Ooredoo, 06 Mobilis, 07 Djezzy).
     *
     * @var list<string>
     */
    private const array MOBILE_PREFIXES = ['054', '055', '056', '065', '066', '067', '069', '070', '077', '078', '079'];

    /**
     * Used only when database/data/names.json is missing or unusable (see names()).
     *
     * @var array{male_first_names: list<array{ar: string, latin: string}>, female_first_names: list<array{ar: string, latin: string}>, family_names: list<array{ar: string, latin: string}>}
     */
    private const array FALLBACK_NAMES = [
        'male_first_names' => [
            ['ar' => 'يوسف', 'latin' => 'Youcef'],
            ['ar' => 'محمد', 'latin' => 'Mohamed'],
            ['ar' => 'أمين', 'latin' => 'Amine'],
            ['ar' => 'عبد القادر', 'latin' => 'Abdelkader'],
            ['ar' => 'إسماعيل', 'latin' => 'Ismail'],
            ['ar' => 'رياض', 'latin' => 'Riad'],
            ['ar' => 'سليمان', 'latin' => 'Slimane'],
            ['ar' => 'بلال', 'latin' => 'Bilal'],
            ['ar' => 'أيوب', 'latin' => 'Ayoub'],
            ['ar' => 'حمزة', 'latin' => 'Hamza'],
            ['ar' => 'عمر', 'latin' => 'Omar'],
            ['ar' => 'إبراهيم', 'latin' => 'Brahim'],
            ['ar' => 'نور الدين', 'latin' => 'Noureddine'],
            ['ar' => 'ياسين', 'latin' => 'Yacine'],
            ['ar' => 'بكير', 'latin' => 'Bekkir'],
        ],
        'female_first_names' => [
            ['ar' => 'أمينة', 'latin' => 'Amina'],
            ['ar' => 'فاطمة الزهراء', 'latin' => 'Fatma Zohra'],
            ['ar' => 'خديجة', 'latin' => 'Khadidja'],
            ['ar' => 'مريم', 'latin' => 'Meriem'],
            ['ar' => 'سارة', 'latin' => 'Sarah'],
            ['ar' => 'إيمان', 'latin' => 'Imane'],
            ['ar' => 'نسرين', 'latin' => 'Nesrine'],
            ['ar' => 'ياسمين', 'latin' => 'Yasmine'],
            ['ar' => 'هاجر', 'latin' => 'Hadjer'],
            ['ar' => 'شيماء', 'latin' => 'Chaima'],
            ['ar' => 'أسماء', 'latin' => 'Asma'],
            ['ar' => 'نور الهدى', 'latin' => 'Nour El Houda'],
            ['ar' => 'رانية', 'latin' => 'Rania'],
            ['ar' => 'لينة', 'latin' => 'Lina'],
            ['ar' => 'عائشة', 'latin' => 'Aicha'],
        ],
        'family_names' => [
            ['ar' => 'بن سالم', 'latin' => 'Bensalem'],
            ['ar' => 'بالحاج', 'latin' => 'Belhadj'],
            ['ar' => 'بن عيسى', 'latin' => 'Benaissa'],
            ['ar' => 'قاسمي', 'latin' => 'Kacemi'],
            ['ar' => 'زروقي', 'latin' => 'Zerrouki'],
            ['ar' => 'عبد اللاوي', 'latin' => 'Abdellaoui'],
            ['ar' => 'شريف', 'latin' => 'Cherif'],
            ['ar' => 'بن يحيى', 'latin' => 'Benyahia'],
            ['ar' => 'باحمد', 'latin' => 'Bahmed'],
            ['ar' => 'بابا أحمد', 'latin' => 'Baba Ahmed'],
            ['ar' => 'حاج إبراهيم', 'latin' => 'Hadj Brahim'],
            ['ar' => 'دادي عدون', 'latin' => 'Daddi Addoun'],
            ['ar' => 'بوزيد', 'latin' => 'Bouzid'],
            ['ar' => 'مرابط', 'latin' => 'Merabet'],
            ['ar' => 'عيساوي', 'latin' => 'Aissaoui'],
        ],
    ];

    /**
     * Used only when database/data/skills.json is missing.
     *
     * @var list<string>
     */
    private const array FALLBACK_SKILLS = [
        'التواصل الفعّال',
        'العمل ضمن فريق',
        'القيادة',
        'إدارة المشاريع',
        'التصوير الفوتوغرافي',
        'التصميم الجرافيكي',
        'البرمجة وتطوير الويب',
        'تنظيم الفعاليات',
    ];

    /**
     * @var array{male_first_names: list<array{ar: string, latin: string}>, female_first_names: list<array{ar: string, latin: string}>, family_names: list<array{ar: string, latin: string}>}|null
     */
    private static ?array $names = null;

    private static bool $namesFromDataset = false;

    /** @var list<string>|null */
    private static ?array $skills = null;

    /** @var list<string>|null BLOCKED_FULL_NAMES normalised by isBlockedFullName() */
    private static ?array $blockedNameKeys = null;

    /**
     * The lists of database/data/names.json, or the built-in fallback lists when the file is missing or when,
     * for either gender, its first and family names cannot form a full name outside BLOCKED_FULL_NAMES.
     *
     * @return array{male_first_names: list<array{ar: string, latin: string}>, female_first_names: list<array{ar: string, latin: string}>, family_names: list<array{ar: string, latin: string}>}
     */
    public static function names(): array
    {
        if (self::$names !== null) {
            return self::$names;
        }

        $dataset = self::readJson(database_path('data/names.json'));
        $names = self::FALLBACK_NAMES;
        self::$namesFromDataset = false;

        if ($dataset !== null) {
            $lists = [];

            foreach (array_keys(self::FALLBACK_NAMES) as $list) {
                $lists[$list] = self::nameList($dataset[$list] ?? null);
            }

            if (self::formsAllowedFullName($lists['male_first_names'], $lists['family_names'])
                && self::formsAllowedFullName($lists['female_first_names'], $lists['family_names'])) {
                $names = $lists;
                self::$namesFromDataset = true;
            }
        }

        return self::$names = $names;
    }

    /**
     * Whether names come from database/data/names.json (false = built-in fallback list).
     */
    public static function usesNamesDataset(): bool
    {
        self::names();

        return self::$namesFromDataset;
    }

    /**
     * @return list<string>
     */
    public static function skills(): array
    {
        if (self::$skills !== null) {
            return self::$skills;
        }

        $dataset = self::readJson(database_path('data/skills.json'));
        $skills = [];

        foreach ((array) ($dataset['skills'] ?? []) as $skill) {
            if (is_string($skill) && trim($skill) !== '') {
                $skills[] = trim($skill);
            }
        }

        return self::$skills = $skills !== [] ? array_values(array_unique($skills)) : self::FALLBACK_SKILLS;
    }

    /**
     * Forget the cached datasets (tests that swap the data files).
     */
    public static function flush(): void
    {
        self::$names = null;
        self::$skills = null;
        self::$namesFromDataset = false;
    }

    /**
     * A random person: Latin-script and Arabic-script full names ("First Family").
     *
     * A pair forming one of BLOCKED_FULL_NAMES is drawn again. Each name is an {ar, latin} unit, so this
     * also excludes the Arabic form, and names() only accepts lists that can form an allowed full name.
     *
     * @param  'male'|'female'|null  $gender
     * @return array{gender: 'male'|'female', first: array{ar: string, latin: string}, family: array{ar: string, latin: string}, name: string, name_ar: string}
     */
    public static function person(Generator $faker, ?string $gender = null): array
    {
        $names = self::names();
        $gender ??= $faker->boolean() ? 'male' : 'female';

        do {
            /** @var array{ar: string, latin: string} $first */
            $first = $faker->randomElement($gender === 'male' ? $names['male_first_names'] : $names['female_first_names']);
            /** @var array{ar: string, latin: string} $family */
            $family = $faker->randomElement($names['family_names']);
        } while (self::isBlockedFullName($first['latin'], $family['latin']));

        return [
            'gender' => $gender,
            'first' => $first,
            'family' => $family,
            'name' => $first['latin'].' '.$family['latin'],
            'name_ar' => $first['ar'].' '.$family['ar'],
        ];
    }

    /**
     * Whether "First Family" is one of BLOCKED_FULL_NAMES, ignoring case, accents, spaces and hyphens.
     */
    public static function isBlockedFullName(string $firstLatin, string $familyLatin): bool
    {
        $normalise = static fn (string $fullName): string => Str::slug($fullName, '');

        self::$blockedNameKeys ??= array_map($normalise, self::BLOCKED_FULL_NAMES);

        return in_array($normalise($firstLatin.' '.$familyLatin), self::$blockedNameKeys, true);
    }

    /**
     * `first.family` in lowercase ASCII, e.g. "fatmazohra.hadjbrahim".
     */
    public static function emailLocalPart(string $firstLatin, string $familyLatin): string
    {
        $first = Str::slug($firstLatin, '');
        $family = Str::slug($familyLatin, '');

        return trim($first.'.'.$family, '.') ?: 'member';
    }

    public static function email(string $localPart): string
    {
        return $localPart.'@'.self::EMAIL_DOMAIN;
    }

    /**
     * An Algerian mobile number: 05/06/07 followed by 8 digits (10 digits, no spaces).
     */
    public static function mobile(Generator $faker): string
    {
        /** @var string $prefix */
        $prefix = $faker->randomElement(self::MOBILE_PREFIXES);

        return $prefix.$faker->numerify('#######');
    }

    /**
     * Student id `YYYY47NNNNNN`: first-enrolment year, Ghardaïa's wilaya code and a six-digit sequence.
     */
    public static function studentId(int $enrolmentYear, int $sequence): string
    {
        return $enrolmentYear.self::WILAYA_CODE.str_pad((string) ($sequence % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * The academic year (start year) a student at this level first enrolled, e.g. L1 → this year, L3 → two years ago.
     */
    public static function enrolmentYear(?AcademicLevel $level, ?int $currentAcademicYear = null): int
    {
        $currentAcademicYear ??= self::currentAcademicYear();

        return match ($level) {
            null, AcademicLevel::L1 => $currentAcademicYear,
            AcademicLevel::L2 => $currentAcademicYear - 1,
            AcademicLevel::L3 => $currentAcademicYear - 2,
            AcademicLevel::M1 => $currentAcademicYear - 3,
            AcademicLevel::M2 => $currentAcademicYear - 4,
            AcademicLevel::Phd => $currentAcademicYear - 6,
        };
    }

    /**
     * The start year of the current academic year (it starts in September).
     */
    public static function currentAcademicYear(): int
    {
        $today = now();

        return $today->month >= 9 ? $today->year : $today->year - 1;
    }

    /**
     * Employee id for teachers (`ENS-#####`) or staff (`ATS-#####`, administrative, technical and service staff).
     */
    public static function employeeId(bool $teacher, int $sequence): string
    {
        return ($teacher ? 'ENS-' : 'ATS-').str_pad((string) ($sequence % 100_000), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Distinct random skills from the curated list.
     *
     * @return list<string>
     */
    public static function randomSkills(Generator $faker, int $min = 2, int $max = 5): array
    {
        $skills = self::skills();
        $count = min(count($skills), $faker->numberBetween($min, $max));

        /** @var list<string> $picked */
        $picked = array_values($faker->randomElements($skills, $count));

        return $picked;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function readJson(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return list<array{ar: string, latin: string}>
     */
    private static function nameList(mixed $entries): array
    {
        $names = [];

        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $arabic = trim((string) ($entry['ar'] ?? ''));
            $latin = trim((string) ($entry['latin'] ?? ''));

            if ($arabic !== '' && $latin !== '') {
                $names[] = ['ar' => $arabic, 'latin' => $latin];
            }
        }

        return $names;
    }

    /**
     * Whether these lists can form at least one full name outside BLOCKED_FULL_NAMES (never when a list is empty).
     *
     * @param  list<array{ar: string, latin: string}>  $firstNames
     * @param  list<array{ar: string, latin: string}>  $familyNames
     */
    private static function formsAllowedFullName(array $firstNames, array $familyNames): bool
    {
        foreach ($firstNames as $first) {
            foreach ($familyNames as $family) {
                if (! self::isBlockedFullName($first['latin'], $family['latin'])) {
                    return true;
                }
            }
        }

        return false;
    }
}
