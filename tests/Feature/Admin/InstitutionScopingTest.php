<?php

use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageBrandingSettings;
use App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings;
use App\Filament\Admin\Pages\Settings\ManageFeatureSettings;
use App\Filament\Admin\Pages\Settings\ManageGeneralSettings;
use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Causes\Pages\CreateCause;
use App\Filament\Admin\Resources\Causes\Pages\EditCause;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\BulkAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Institution scoping of the admin modules (contract §7.2, §9.2 T2): institution administrators' access, per-record
 * authorisation of bulk actions, institution fields of the academic resources, national causers in the audit trail.
 */

describe('institution administrators', function (): void {
    beforeEach(function (): void {
        $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());
    });

    it('open the member and academic pages of their institution', function (Closure $url): void {
        $this->get($url())->assertOk();
    })->with([
        'users' => [fn (): string => UserResource::getUrl('index')],
        'user create' => [fn (): string => UserResource::getUrl('create')],
        'faculties' => [fn (): string => FacultyResource::getUrl('index')],
        'faculty create' => [fn (): string => FacultyResource::getUrl('create')],
        'departments' => [fn (): string => DepartmentResource::getUrl('index')],
        'causes' => [fn (): string => CauseResource::getUrl('index')],
        'activity log' => [fn (): string => ActivityResource::getUrl('index')],
    ]);

    it('get 403 on the settings pages and the roles resource', function (Closure $url): void {
        $this->get($url())->assertForbidden();
    })->with([
        'general settings' => [fn (): string => ManageGeneralSettings::getUrl()],
        'branding settings' => [fn (): string => ManageBrandingSettings::getUrl()],
        'company profile settings' => [fn (): string => ManageCompanyProfileSettings::getUrl()],
        'feature settings' => [fn (): string => ManageFeatureSettings::getUrl()],
        'registration settings' => [fn (): string => ManageRegistrationSettings::getUrl()],
        'roles index' => [fn (): string => RoleResource::getUrl('index')],
        'roles edit' => [fn (): string => RoleResource::getUrl('edit', ['record' => RoleModel::findByName(Role::Teacher->value)])],
    ]);
});

it('authorises every bulk action of the scoped resources per record, except the exports', function (string $page): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $bulkActions = collect(Livewire::test($page)->instance()->getTable()->getFlatBulkActions())
        ->reject(fn (BulkAction $action): bool => $action instanceof ExportBulkAction);

    expect($bulkActions)->not->toBeEmpty();

    $bulkActions->each(fn (BulkAction $action, string $name) => expect($action->shouldAuthorizeIndividualRecords())
        ->toBeTrue("Bulk action [{$name}] of [{$page}] does not authorise each record."));
})->with([
    'users' => [ListUsers::class],
    'faculties' => [ListFaculties::class],
    'departments' => [ListDepartments::class],
    'causes' => [ListCauses::class],
]);

describe('faculties', function (): void {
    beforeEach(function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    });

    it('accept the same code in two institutions, never twice in one', function (): void {
        $other = createInstitution();
        Faculty::factory()->create(['code' => 'FSECG']);

        $form = fn (int $institutionId) => Livewire::test(CreateFaculty::class)
            ->fillForm([
                'institution_id' => $institutionId,
                'code' => 'FSECG',
                'name' => ['ar' => 'كلية العلوم الاقتصادية', 'fr' => 'Faculté des sciences économiques', 'en' => null],
            ])
            ->call('create');

        $form(primaryInstitution()->id)->assertHasFormErrors(['code' => 'unique']);
        $form($other->id)->assertHasNoFormErrors();

        expect(Faculty::query()->where('code', 'FSECG')->pluck('institution_id')->sort()->values()->all())
            ->toBe([primaryInstitution()->id, $other->id]);
    });

    it('lock the institution of a faculty that has departments or members', function (): void {
        $other = createInstitution();
        $withDepartments = Department::factory()->create()->faculty;
        $empty = Faculty::factory()->create();

        Livewire::test(EditFaculty::class, ['record' => $withDepartments->getRouteKey()])
            ->assertFormFieldDisabled('institution_id');

        Livewire::test(EditFaculty::class, ['record' => $empty->getRouteKey()])
            ->assertFormFieldEnabled('institution_id')
            ->fillForm(['institution_id' => $other->id])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($empty->refresh()->institution_id)->toBe($other->id)
            ->and($withDepartments->refresh()->institution_id)->toBe(primaryInstitution()->id);
    });

    it('show the institution column while every institution is listed', function (): void {
        $other = createInstitution();
        $faculty = Faculty::factory()->forInstitution($other)->create();

        Livewire::test(ListFaculties::class)
            ->assertTableColumnStateSet('institution.name', $other->name, record: $faculty)
            ->filterTable('institution', $other->id)
            ->assertCanSeeTableRecords([$faculty]);
    });
});

describe('departments', function (): void {
    it('follow their faculty’s institution and keep codes unique per institution', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
        $other = createInstitution();
        $otherFaculty = Faculty::factory()->forInstitution($other)->create();
        Department::factory()->create(['code' => 'DMI']);

        Livewire::test(CreateDepartment::class)
            ->fillForm([
                'faculty_id' => $otherFaculty->id,
                'code' => 'DMI',
                'name' => ['ar' => 'قسم الرياضيات والإعلام الآلي', 'fr' => null, 'en' => null],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Department::query()->where('faculty_id', $otherFaculty->id)->sole();

        expect($created->institution_id)->toBe($other->id);

        Livewire::test(CreateDepartment::class)
            ->fillForm([
                'faculty_id' => $otherFaculty->id,
                'code' => 'DMI',
                'name' => ['ar' => 'قسم آخر', 'fr' => null, 'en' => null],
            ])
            ->call('create')
            ->assertHasFormErrors(['code' => 'unique']);
    });
});

describe('causes', function (): void {
    it('are shared when a national administrator leaves the institution empty, local otherwise', function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

        Livewire::test(CreateCause::class)
            ->assertSchemaStateSet(['institution_id' => null])
            ->fillForm(['name' => ['ar' => 'السلامة المرورية', 'fr' => null, 'en' => 'Road safety']])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateCause::class)
            ->fillForm(['institution_id' => primaryInstitution()->id, 'name' => ['ar' => 'حماية الواحات', 'fr' => null, 'en' => 'Oasis care']])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Cause::query()->where('slug', 'road-safety')->sole()->isShared())->toBeTrue()
            ->and(Cause::query()->where('slug', 'oasis-care')->sole()->institution_id)->toBe(primaryInstitution()->id);
    });

    it('are local to the institution of an institution administrator, who cannot edit shared causes', function (): void {
        $shared = Cause::factory()->create();
        $local = Cause::factory()->forInstitution(primaryInstitution())->create();
        $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

        Livewire::test(CreateCause::class)
            ->assertFormFieldHidden('institution_id')
            ->fillForm(['name' => ['ar' => 'الدعم المدرسي في القصور', 'fr' => null, 'en' => 'Ksour tutoring']])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Cause::query()->where('slug', 'ksour-tutoring')->sole()->institution_id)->toBe(primaryInstitution()->id);

        Livewire::test(ListCauses::class)
            ->assertActionHidden(TestAction::make('edit')->table($shared))
            ->assertActionVisible(TestAction::make('edit')->table($local))
            ->assertTableColumnStateSet('scope', primaryInstitution()->name, record: $local);

        Livewire::test(EditCause::class, ['record' => $shared->getRouteKey()])->assertForbidden();
    });
});

describe('activity log', function (): void {
    it('names a national administrator acting in an institution as the causer for its institution administrator', function (): void {
        $national = User::factory()->admin()->create(['name' => 'Rachid National', 'name_ar' => 'رشيد الوطني']);
        $faculty = Faculty::factory()->create();
        $entry = activity()->causedBy($national)->performedOn($faculty)->event('updated')->log('updated');

        $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

        Livewire::test(ListActivities::class)
            ->assertCanSeeTableRecords([Activity::query()->findOrFail($entry->id)])
            ->assertTableColumnStateSet('causer_name', 'رشيد الوطني', record: $entry)
            ->searchTable('رشيد الوطني')
            ->assertCanSeeTableRecords([Activity::query()->findOrFail($entry->id)]);
    });
});
