<?php

use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Models\Export;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;

/*
 * Isolation of the reference-data and audit exports (contract §9.3): the CSV started by an institution administrator
 * of B contains only B's rows (plus the shared causes), proven through a real queue round trip as in
 * tests/Feature/Admin/Isolation/ExportIsolationTest.php.
 */

/**
 * Starts the export of the given list page, runs the queued jobs in a fresh state and returns the CSV content
 * (data rows of every chunk, header excluded).
 *
 * @param  class-string  $page
 */
function exportListThroughTheQueue(string $page): string
{
    config(['queue.default' => 'database']);
    $disk = (string) config('filament.default_filesystem_disk');
    Storage::fake($disk === 'public' ? 'local' : $disk);

    Livewire::test($page)
        ->callAction(TestAction::make('export'))
        ->assertHasNoErrors();

    app()->forgetScopedInstances();
    auth()->forgetGuards();

    // A worker stops when its process exceeds `--memory`: the test process already holds the whole suite.
    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--memory' => 4096]);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0);

    $export = Export::query()->latest('id')->firstOrFail();

    expect($export->completed_at)->not->toBeNull()
        ->and($export->user)->toBeInstanceOf(User::class);

    $files = collect($export->getFileDisk()->files($export->getFileDirectory()))
        ->filter(fn (string $file): bool => Str::endsWith($file, '.csv') && ! Str::endsWith($file, 'headers.csv'))
        ->sort()
        ->values();

    expect($files)->not->toBeEmpty();

    return $files->map(fn (string $file): string => (string) $export->getFileDisk()->get($file))->implode('');
}

/**
 * A translatable name carrying an ASCII marker in every language.
 *
 * @return array{ar: string, fr: string, en: string}
 */
function exportMarkerName(string $marker): array
{
    return ['ar' => 'اسم '.$marker, 'fr' => 'Nom '.$marker, 'en' => 'Name '.$marker];
}

beforeEach(function (): void {
    $world = TwoInstitutions::create();

    // Distinct names per institution (the factories draw from short lists), renamed unrestricted like the fixture.
    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        foreach (['a', 'b'] as $key) {
            $marker = strtoupper($key);
            $world->faculty[$key]->update(['name' => exportMarkerName('FACMARK'.$marker)]);
            $world->department[$key]->update(['name' => exportMarkerName('DEPMARK'.$marker)]);
            $world->cause[$key]->update(['name' => exportMarkerName('CAUSEMARK'.$marker)]);
        }

        $world->sharedCause->update(['name' => exportMarkerName('CAUSEMARKSHARED')]);
    });

    $this->world = $world;
    $this->actingAs($world->admin['b']);
});

it('exports only the faculties of B for an institution administrator of B', function (): void {
    $csv = exportListThroughTheQueue(ListFaculties::class);

    expect($csv)->toContain('FACMARKB')
        ->not->toContain('FACMARKA');
});

it('exports only the departments of B for an institution administrator of B', function (): void {
    $csv = exportListThroughTheQueue(ListDepartments::class);

    expect($csv)->toContain('DEPMARKB')
        ->not->toContain('DEPMARKA')
        ->not->toContain('FACMARKA');
});

it('exports only the causes of B and the shared ones for an institution administrator of B', function (): void {
    $csv = exportListThroughTheQueue(ListCauses::class);

    expect($csv)->toContain('CAUSEMARKB')
        ->toContain('CAUSEMARKSHARED')
        ->not->toContain('CAUSEMARKA');
});

it('exports only the audit entries of B for an institution administrator of B', function (): void {
    $csv = exportListThroughTheQueue(ListActivities::class);

    expect($csv)->toContain('FACMARKB')
        ->toContain('DEPMARKB')
        ->toContain('CAUSEMARKB')
        ->not->toContain('FACMARKA')
        ->not->toContain('DEPMARKA')
        ->not->toContain('CAUSEMARKA')
        ->not->toContain('CAUSEMARKSHARED');
});
