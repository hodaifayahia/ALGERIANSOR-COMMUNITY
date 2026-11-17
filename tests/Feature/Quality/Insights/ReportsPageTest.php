<?php

use App\Filament\Admin\Pages\Reports;
use App\Filament\Exports\AttendanceExporter;
use App\Filament\Exports\CertificateExporter;
use App\Filament\Exports\LocalizedExporter;
use App\Filament\Exports\ProjectExporter;
use App\Filament\Exports\VolunteerHourExporter;
use App\Models\Export;
use App\Models\Project;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\get;

/*
 * Reports page (Phase 9 contract §8.1, ADR P9-E, P9-E2): access matrix, the five exports and their gates, and the four
 * new exporters (columns, Arabic labels, formula-injection prevention, data minimisation, rows of the institution
 * view only through a real queue round trip, like ExportIsolationTest).
 */

beforeEach(function (): void {
    $this->world = QualityWorld::create();
});

/**
 * Starts one export of the Reports page, runs the queued jobs in a fresh state and returns the CSV data rows.
 */
function exportReportThroughTheQueue(string $action): string
{
    config(['queue.default' => 'database']);
    $disk = (string) config('filament.default_filesystem_disk');
    Storage::fake($disk === 'public' ? 'local' : $disk);

    Livewire::test(Reports::class)
        ->callAction(TestAction::make($action))
        ->assertHasNoErrors();

    app()->forgetScopedInstances();
    auth()->forgetGuards();

    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--memory' => 4096]);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0);

    $export = Export::query()->latest('id')->firstOrFail();

    $files = collect($export->getFileDisk()->files($export->getFileDirectory()))
        ->filter(fn (string $file): bool => Str::endsWith($file, '.csv') && ! Str::endsWith($file, 'headers.csv'))
        ->sort()
        ->values();

    expect($export->completed_at)->not->toBeNull()
        ->and($files)->not->toBeEmpty();

    return $files->map(fn (string $file): string => (string) $export->getFileDisk()->get($file))->implode('');
}

it('opens the Reports page only to members with View:Reports', function (string $member, int $status): void {
    QualityWorld::actingInPanel($this->world->everyone()[$member], 'admin');

    $response = get(Reports::getUrl(panel: 'admin'))->assertStatus($status);

    if ($status === 200) {
        $response->assertSee(__('insights.reports.attendance.title'));
    }
})->with([
    'national admin' => ['national', 200],
    'institution admin A' => ['admin.a', 200],
    'institution admin B' => ['admin.b', 200],
    'media cell (admin panel without the permission)' => ['mediaCell', 403],
    'teacher A (sent to their own panel)' => ['teacher.a', 302],
    'student A (sent to their own panel)' => ['member.a', 302],
    'partner (sent to their own panel)' => ['partner', 302],
]);

it('offers the five exports to an institution administrator', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');

    $page = Livewire::test(Reports::class)->assertOk();

    foreach (array_keys(Reports::EXPORTS) as $action) {
        $page->assertActionVisible($action);
    }

    expect($page->instance()->availableExports())->toBe(['members', 'attendance', 'volunteer_hours', 'projects', 'certificates']);
});

it('hides each export the member may not list', function (): void {
    $member = $this->world->mediaCell;
    $member->givePermissionTo(Reports::PERMISSION);
    QualityWorld::actingInPanel($member, 'admin');

    Livewire::test(Reports::class)
        ->assertOk()
        ->assertActionHidden('members')
        ->assertActionHidden('certificates')
        ->assertActionVisible('attendance');
});

it('exports only the rows of institution A', function (string $action, string $marker): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');

    $csv = exportReportThroughTheQueue($action);

    expect($csv)->toContain($marker === 'code' ? $this->world->certificate['a']->code : QualityWorld::TERM.' A')
        ->not->toContain(QualityWorld::TERM.' B')
        ->not->toContain($this->world->certificate['b']->code)
        ->not->toContain($this->world->member['a']->email)
        ->not->toContain($this->world->member['b']->name);
})->with([
    'attendance' => ['attendance', 'title'],
    'volunteer hours' => ['volunteer_hours', 'title'],
    'projects' => ['projects', 'title'],
    'certificates' => ['certificates', 'code'],
]);

it('exports the rows of the institution a national administrator selects', function (): void {
    QualityWorld::actingInPanel($this->world->national, 'admin');
    CurrentInstitution::instance()->viewAs($this->world->b->id);

    $csv = exportReportThroughTheQueue('attendance');

    expect($csv)->toContain(QualityWorld::TERM.' B')
        ->toContain($this->world->member['b']->name)
        ->not->toContain(QualityWorld::TERM.' A');
});

it('labels every column in Arabic and leaves out contact details and notes', function (string $exporter): void {
    app()->setLocale('ar');

    /** @var class-string<LocalizedExporter> $exporter */
    $columns = $exporter::getColumns();
    $names = array_map(fn (ExportColumn $column): string => $column->getName(), $columns);

    foreach ($columns as $column) {
        expect($column->getLabel())->not->toBeEmpty()
            ->not->toStartWith('admin.')
            ->not->toStartWith('models.');
    }

    expect($names)->not->toContain('email', 'user.email', 'phone', 'user.profile.phone', 'review_note', 'description', 'decision_note', 'revocation_reason', 'ticket_code', 'budget_estimate');
})->with([
    'attendance' => AttendanceExporter::class,
    'volunteer hours' => VolunteerHourExporter::class,
    'projects' => ProjectExporter::class,
    'certificates' => CertificateExporter::class,
]);

it('prevents formula injection on every free-text column', function (string $exporter, array $freeText): void {
    /** @var class-string<LocalizedExporter> $exporter */
    $protected = collect($exporter::getColumns())
        ->filter(fn (ExportColumn $column): bool => $column->shouldPreventFormulaInjection())
        ->map(fn (ExportColumn $column): string => $column->getName())
        ->values()
        ->all();

    expect($protected)->toBe($freeText);
})->with([
    'attendance' => [AttendanceExporter::class, ['event.title', 'member_name_ar', 'member_name']],
    'volunteer hours' => [VolunteerHourExporter::class, ['initiative.title', 'user.name_ar', 'user.name']],
    'projects' => [ProjectExporter::class, ['title', 'lead.name']],
    'certificates' => [CertificateExporter::class, ['code', 'holder_name', 'title']],
]);

it('neutralises a formula in an exported project title', function (): void {
    $project = CurrentInstitution::instance()->runUnrestricted(function (): Project {
        $project = $this->world->project['a'];
        $project->forceFill(['title' => '=HYPERLINK("https://evil.example","x")'])->save();

        return $project->load('lead')->loadCount('members');
    });

    $row = ProjectExporter::test(['title' => 'Title'], ['locale' => 'ar'])->export($project);

    expect($row)->toBe(['\'=HYPERLINK("https://evil.example","x")']);
});
