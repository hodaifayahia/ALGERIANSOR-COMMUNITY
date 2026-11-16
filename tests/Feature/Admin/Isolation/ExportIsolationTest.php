<?php

use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\Export;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;

/*
 * Isolation suite (contract §9.3): the CSV export contains only the rows of the exporting member's view, proven
 * through a real queue round trip. The export is started in the request, then the application forgets its scoped
 * state and guards (like a fresh worker), and `queue:work` runs the jobs: the worker restores the institution state
 * from the hidden Context of the job payload, and the bound App\Models\Export resolves its user in every mode.
 */

/**
 * Starts the members export of the users list, runs the queued jobs in a fresh state and returns the CSV content
 * (data rows of every chunk, header excluded).
 */
function exportMembersThroughTheQueue(): string
{
    config(['queue.default' => 'database']);
    $disk = (string) config('filament.default_filesystem_disk');
    Storage::fake($disk === 'public' ? 'local' : $disk);

    Livewire::test(ListUsers::class)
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

beforeEach(function (): void {
    $this->world = TwoInstitutions::create();
});

it('exports only the members of A for an institution administrator of A', function (): void {
    $world = $this->world;
    $this->actingAs($world->admin['a']);

    $csv = exportMembersThroughTheQueue();

    foreach ($world->membersOf('a') as $member) {
        expect($csv)->toContain($member->email);
    }

    foreach ([...$world->membersOf('b'), $world->national, $world->partner] as $member) {
        expect($csv)->not->toContain($member->email);
    }
});

it('exports only the members of B for a national administrator viewing B', function (): void {
    $world = $this->world;
    $world->viewAsNational($world->b);

    $csv = exportMembersThroughTheQueue();

    foreach ($world->membersOf('b') as $member) {
        expect($csv)->toContain($member->email);
    }

    foreach ([...$world->membersOf('a'), $world->national, $world->partner] as $member) {
        expect($csv)->not->toContain($member->email);
    }

    expect(Export::query()->latest('id')->firstOrFail()->user?->is($world->national))->toBeTrue();
});
