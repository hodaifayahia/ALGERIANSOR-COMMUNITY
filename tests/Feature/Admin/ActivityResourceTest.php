<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use App\Filament\Admin\Resources\Activities\Tables\ActivitiesTable;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Models\Activity;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('lists audit entries with their causer, event and subject', function (): void {
    $faculty = Faculty::factory()->create();
    $faculty->update(['code' => 'FNEW']);

    $updated = Activity::query()->where('event', 'updated')->where('subject_id', $faculty->id)->sole();

    Livewire::test(ListActivities::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$updated])
        ->assertTableColumnStateSet('causer_name', $this->admin->display_name, record: $updated)
        ->assertTableColumnFormattedStateSet('event', __('admin.activities.events.updated'), record: $updated)
        ->assertTableColumnFormattedStateSet('subject_type', __('models.faculty.singular'), record: $updated);
});

it('loads the roles of member subjects with the entries, deleted members included', function (): void {
    $member = createUser(Role::Student);
    $member->update(['name_ar' => 'اسم معدَّل']);
    $member->delete();

    $entries = ActivitiesTable::withRelations(Activity::query())
        ->where('subject_type', $member->getMorphClass())
        ->where('subject_id', $member->id)
        ->get();

    expect($entries)->not->toBeEmpty();

    foreach ($entries as $entry) {
        expect($entry->subject)->toBeInstanceOf(User::class)
            ->and($entry->subject->relationLoaded('roles'))->toBeTrue();
    }
});

it('filters entries by event, subject type, causer and date', function (): void {
    $faculty = Faculty::factory()->create();
    $member = createUser(Role::Student);
    $member->update(['name_ar' => 'اسم معدَّل']);

    $facultyCreated = Activity::query()->where('subject_type', Faculty::class)->where('subject_id', $faculty->id)->where('event', 'created')->sole();
    $memberUpdated = Activity::query()->where('subject_type', User::class)->where('subject_id', $member->id)->where('event', 'updated')->sole();
    $memberUpdated->forceFill(['created_at' => now()->subMonth()])->save();

    Livewire::test(ListActivities::class)
        ->filterTable('event', 'updated')
        ->assertCanSeeTableRecords([$memberUpdated])
        ->assertCanNotSeeTableRecords([$facultyCreated])
        ->resetTableFilters()
        ->filterTable('subject_type', Faculty::class)
        ->assertCanSeeTableRecords([$facultyCreated])
        ->assertCanNotSeeTableRecords([$memberUpdated])
        ->resetTableFilters()
        ->filterTable('causer', $this->admin->id)
        ->assertCanSeeTableRecords([$facultyCreated, $memberUpdated])
        ->resetTableFilters()
        ->filterTable('created_at', ['from' => now()->subDay()->toDateString(), 'until' => null])
        ->assertCanSeeTableRecords([$facultyCreated])
        ->assertCanNotSeeTableRecords([$memberUpdated]);
});

it('searches entries by the name of the member who acted', function (): void {
    $other = User::factory()->admin()->create(['name' => 'Rachid Tikiouine', 'name_ar' => 'رشيد تيكيوين']);

    $ownEntry = activity()->causedBy($this->admin)->log('own');
    $otherEntry = activity()->causedBy($other)->log('other');

    Livewire::test(ListActivities::class)
        ->searchTable('تيكيوين')
        ->assertCanSeeTableRecords([$otherEntry])
        ->assertCanNotSeeTableRecords([$ownEntry]);
});

it('shows a readable old and new comparison in the view modal', function (): void {
    $faculty = Faculty::factory()->create(['name' => ['ar' => 'كلية قديمة', 'fr' => 'Ancienne faculté']]);
    $faculty->update(['name' => ['ar' => 'كلية جديدة', 'fr' => 'Nouvelle faculté'], 'is_active' => false]);

    $activity = Activity::query()->where('event', 'updated')->where('subject_id', $faculty->id)->sole();

    Livewire::test(ListActivities::class)
        ->mountAction(TestAction::make(ViewAction::class)->table($activity))
        ->assertMountedActionModalSee([
            __('admin.activities.changes.old'),
            __('admin.activities.changes.new'),
            'كلية قديمة',
            'كلية جديدة',
            'Nouvelle faculté',
            __('models.attributes.is_active'),
        ]);

    $rows = collect(ActivityPresenter::changes($activity))->keyBy('attribute');

    expect($rows['is_active']['old'][0]['text'])->toBe(__('admin.common.yes'))
        ->and($rows['is_active']['new'][0]['text'])->toBe(__('admin.common.no'))
        ->and($rows['name']['new'])->toBe([
            ['text' => 'كلية جديدة', 'locale' => 'ar', 'swatch' => null],
            ['text' => 'Nouvelle faculté', 'locale' => 'fr', 'swatch' => null],
        ]);
});

it('shows the reason of account decisions', function (): void {
    Notification::fake();
    $pending = User::factory()->teacher()->pending()->create();
    app(AccountStatusWorkflow::class)->reject($pending, $this->admin, 'الملف غير مكتمل.');

    $activity = Activity::query()->where('event', 'rejected')->sole();

    Livewire::test(ListActivities::class)
        ->mountAction(TestAction::make(ViewAction::class)->table($activity))
        ->assertMountedActionModalSee([
            'الملف غير مكتمل.',
            __('enums.account_status.pending'),
            __('enums.account_status.rejected'),
        ]);
});

it('cannot create, edit or delete audit entries', function (): void {
    $activity = activity()->log('test');

    expect(ActivityResource::canCreate())->toBeFalse()
        ->and(ActivityResource::hasPage('create'))->toBeFalse()
        ->and(ActivityResource::hasPage('edit'))->toBeFalse()
        ->and(ActivityResource::canDelete($activity))->toBeFalse();

    Livewire::test(ListActivities::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('delete')->table($activity));
});

it('names deleted causers and system entries', function (): void {
    $member = createUser(Role::Student);
    $activity = activity()->causedBy($member)->log('test');
    $member->forceDelete();

    $system = activity()->causedByAnonymous()->log('system');

    expect(ActivityPresenter::causerName($activity->refresh()->load('causer')))->toBe(__('admin.activities.deleted_causer'))
        ->and(ActivityPresenter::causerName($system->refresh()->load('causer')))->toBe(__('admin.activities.system'));
});

it('lists the permission changes of a role with its translated name', function (): void {
    RoleModel::findByName(Role::MediaCell->value)->givePermissionTo('Impersonate:User');

    $granted = Activity::query()->where('event', 'permissions_granted')->sole();

    expect(ActivityPresenter::subjectTypeOptions())->toContain(__('models.role.singular'))
        ->and(ActivityPresenter::eventOptions())->toHaveKey('permissions_granted', __('admin.activities.events.permissions_granted'))
        ->and(ActivityPresenter::eventColor('permissions_granted'))->toBe('success')
        ->and(ActivityPresenter::eventColor('permissions_revoked'))->toBe('danger');

    Livewire::test(ListActivities::class)
        ->filterTable('subject_type', RoleModel::class)
        ->filterTable('event', 'permissions_granted')
        ->assertCanSeeTableRecords([$granted])
        ->assertTableColumnFormattedStateSet('subject_type', __('models.role.singular'), record: $granted)
        ->assertTableColumnFormattedStateSet('event', __('admin.activities.events.permissions_granted'), record: $granted)
        ->assertSee(Role::MediaCell->getLabel());
});
