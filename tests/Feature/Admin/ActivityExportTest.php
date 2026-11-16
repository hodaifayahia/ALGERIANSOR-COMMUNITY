<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Filament\Exports\ActivityExporter;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as PermissionRole;

/*
 * Excel/CSV export of the audit trail (spec 7.1): the filtered table or a selection, rendered in the language
 * of the member who starts it, with deleted members still named and without the raw properties payload.
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('exports the filtered audit trail in the language of the administrator', function (): void {
    $fake = ExportAction::fake();
    $other = User::factory()->admin()->create(['name' => 'Rachid Tikiouine', 'name_ar' => 'رشيد تيكيوين']);
    $faculty = Faculty::factory()->create();

    activity()->causedBy($this->admin)->performedOn($faculty)->event('updated')->log('updated');
    $matching = activity()->causedBy($other)->performedOn($faculty)->event('updated')->log('updated');
    activity()->causedBy($other)->performedOn($faculty)->event('deleted')->log('deleted');

    Livewire::test(ListActivities::class)
        ->filterTable('event', 'updated')
        ->searchTable('تيكيوين')
        ->callAction(TestAction::make('export'))
        ->assertHasNoErrors();

    $fake->assertDispatched(ActivityExporter::class, fn (Export $export, Builder $query, array $columnMap, array $options): bool => ($options['locale'] ?? null) === 'ar'
        && array_keys($columnMap) === ['created_at', 'causer_name', 'event', 'subject_type', 'subject', 'changed_attributes']
        && array_map(intval(...), $query->get()->modelKeys()) === [$matching->id]);
});

it('exports a selection of audit entries', function (): void {
    $fake = ExportBulkAction::fake();
    $selected = activity()->causedBy($this->admin)->log('selected');
    activity()->causedBy($this->admin)->log('other');

    Livewire::test(ListActivities::class)
        ->selectTableRecords([$selected->id])
        ->callAction(TestAction::make('export')->table()->bulk())
        ->assertHasNoErrors();

    $fake->assertDispatched(ActivityExporter::class, fn (Export $export, Builder $query, array $columnMap, array $options, array $formats, ?array $records): bool => $records !== null
        && array_map(intval(...), $records) === [$selected->id]);
});

it('keeps deleted members named in the table and in the export', function (): void {
    $fake = ExportAction::fake();
    $member = createUser(Role::Student, ['name_ar' => 'سليمة بوعمامة']);
    $entry = activity()->causedBy($member)->performedOn($member)->event('updated')->log('updated');
    $member->delete();

    Livewire::test(ListActivities::class)
        ->assertTableColumnStateSet('causer_name', 'سليمة بوعمامة', record: $entry)
        ->assertTableColumnHasDescription('subject_type', 'سليمة بوعمامة', record: $entry)
        ->callAction(TestAction::make('export'))
        ->assertHasNoErrors();

    $dispatched = null;

    $fake->assertDispatched(ActivityExporter::class, function (Export $export, Builder $query, array $columnMap, array $options) use (&$dispatched): bool {
        $dispatched = compact('query', 'columnMap', 'options');

        return true;
    });

    // Like the export job: load the entries with the serialized query, then render each row.
    $row = ActivityExporter::test($dispatched['columnMap'], $dispatched['options'])
        ->export($dispatched['query']->find([$entry->id])->sole());

    expect(array_combine(array_keys($dispatched['columnMap']), $row))->toMatchArray([
        'causer_name' => 'سليمة بوعمامة',
        'subject_type' => __('models.user.singular'),
        'subject' => 'سليمة بوعمامة',
    ]);
});

it('renders readable rows without the properties payload', function (): void {
    Notification::fake();
    $actor = User::factory()->admin()->create(['name' => 'Nadia Hamidi', 'name_ar' => 'نادية حميدي']);
    $pending = User::factory()->teacher()->pending()->create(['name' => 'Karim Benali', 'name_ar' => 'كريم بن علي']);
    app(AccountStatusWorkflow::class)->reject($pending, $actor, 'Dossier incomplet : pièce manquante.');

    $activity = Activity::query()->where('event', 'rejected')->sole();
    $activity->forceFill(['created_at' => '2026-11-02 09:15:30'])->save();

    $columnMap = collect(ActivityExporter::getColumns())
        ->mapWithKeys(fn (ExportColumn $column): array => [$column->getName() => (string) $column->getLabel()])
        ->all();

    $row = ActivityExporter::test($columnMap, ['locale' => 'fr'])
        ->export(ActivityExporter::modifyQuery(Activity::query())->findOrFail($activity->id));

    expect(array_combine(array_keys($columnMap), $row))->toBe([
        'created_at' => '2026-11-02 09:15:30',
        'causer_name' => 'Nadia Hamidi',
        'event' => __('admin.activities.events.rejected', [], 'fr'),
        'subject_type' => __('models.user.singular', [], 'fr'),
        'subject' => 'Karim Benali',
        'subject_uuid' => $pending->uuid,
        'changed_attributes' => __('models.attributes.status', [], 'fr'),
        'description' => 'rejected',
        'log_name' => 'default',
    ])
        ->and(implode(' ', $row))->not->toContain('Dossier incomplet')
        ->and(array_keys($columnMap))->not->toContain('properties')
        ->and(array_keys($columnMap))->not->toContain('attribute_changes');
});

it('stops offering the export to a member who may no longer read the audit trail', function (): void {
    $fake = ExportAction::fake();
    activity()->causedBy($this->admin)->log('entry');

    $page = Livewire::test(ListActivities::class)
        ->assertActionVisible(TestAction::make('export'))
        ->assertActionVisible(TestAction::make('export')->table()->bulk());

    PermissionRole::findByName(Role::Admin->value, 'web')->revokePermissionTo('ViewAny:Activity');

    // The export checks the permission itself, and the page left open refuses its next request.
    $page->assertActionHidden(TestAction::make('export'))
        ->call('mountAction', 'export')
        ->assertForbidden();

    $fake->assertNothingDispatched();
});

it('keeps the audit trail and its export closed to members without the permission', function (): void {
    $this->actingAs(createUser(Role::MediaCell));

    Livewire::test(ListActivities::class)->assertForbidden();
});
