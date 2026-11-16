<?php

use Database\Factories\Support\DemoData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

afterEach(function (): void {
    DemoData::flush();
});

/**
 * Load these lists as if they were database/data/names.json (DemoData keeps them until flush()).
 *
 * @param  array{male_first_names: list<array{ar: string, latin: string}>, female_first_names: list<array{ar: string, latin: string}>, family_names: list<array{ar: string, latin: string}>}  $lists
 */
function loadDemoNamesDataset(array $lists): void
{
    $databasePath = database_path();
    $temporaryPath = storage_path('framework/testing/demo-names-'.Str::random(12));
    File::ensureDirectoryExists($temporaryPath.'/data');
    File::put($temporaryPath.'/data/names.json', json_encode($lists, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

    try {
        app()->useDatabasePath($temporaryPath);
        DemoData::flush();
        DemoData::names();
    } finally {
        app()->useDatabasePath($databasePath);
        File::deleteDirectory($temporaryPath);
    }
}

it('never draws the full name of a real public figure but keeps each of its names for other people', function (): void {
    $faker = fake();
    $faker->seed(20261116);

    $people = collect(range(1, 10_000))->map(fn (): array => DemoData::person($faker));
    $faker->seed();

    expect($people->pluck('name')->intersect([
        'Lakhdar Brahimi', 'Mustapha Cherif', 'Abderrahmane Bakelli', 'Brahim Bahaz',
        'Ahmed Baba Ammi', 'Mohamed Baba Ammi', 'Djamila Daddi Addoun',
    ])->values()->all())->toBe([]);
    expect($people->pluck('name_ar')->intersect([
        'لخضر براهيمي', 'مصطفى شريف', 'عبد الرحمان بكلي', 'إبراهيم بهاز',
        'أحمد بابا عمي', 'محمد بابا عمي', 'جميلة دادي عدون',
    ])->values()->all())->toBe([]);
    expect($people->pluck('first.latin'))->toContain('Lakhdar', 'Mustapha', 'Abderrahmane', 'Brahim', 'Ahmed', 'Mohamed', 'Djamila');
    expect($people->pluck('family.latin'))->toContain('Brahimi', 'Cherif', 'Bakelli', 'Bahaz', 'Baba Ammi', 'Daddi Addoun');
});

it('blocks a full name only as a pair, whatever its case, accents or hyphens', function (string $first, string $family, bool $isBlocked): void {
    expect(DemoData::isBlockedFullName($first, $family))->toBe($isBlocked);
})->with([
    'the listed spelling' => ['Lakhdar', 'Brahimi', true],
    'another letter case' => ['DJAMILA', 'daddi addoun', true],
    'a hyphenated family name' => ['Djamila', 'Daddi-Addoun', true],
    'an accented spelling' => ['Mustapha', 'Chérif', true],
    'a blocked first name with another family name' => ['Lakhdar', 'Bahaz', false],
    'a blocked family name with another first name' => ['Meriem', 'Daddi Addoun', false],
]);

it('falls back to the built-in names when the dataset can only form blocked full names', function (): void {
    loadDemoNamesDataset([
        'male_first_names' => [['ar' => 'لخضر', 'latin' => 'Lakhdar']],
        'female_first_names' => [['ar' => 'جميلة', 'latin' => 'Djamila']],
        'family_names' => [['ar' => 'براهيمي', 'latin' => 'Brahimi']],
    ]);

    expect(DemoData::usesNamesDataset())->toBeFalse();
    expect(DemoData::person(fake(), 'male')['name'])->not->toBe('Lakhdar Brahimi');
});

it('keeps a dataset that can still form an allowed full name and draws only that name from it', function (): void {
    loadDemoNamesDataset([
        'male_first_names' => [['ar' => 'لخضر', 'latin' => 'Lakhdar']],
        'female_first_names' => [['ar' => 'جميلة', 'latin' => 'Djamila']],
        'family_names' => [['ar' => 'براهيمي', 'latin' => 'Brahimi'], ['ar' => 'بهاز', 'latin' => 'Bahaz']],
    ]);

    $names = collect(range(1, 20))->map(fn (): string => DemoData::person(fake(), 'male')['name'])->unique();

    expect(DemoData::usesNamesDataset())->toBeTrue();
    expect($names->values()->all())->toBe(['Lakhdar Bahaz']);
});
