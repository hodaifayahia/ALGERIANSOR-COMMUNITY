<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Admin\Resources\Departments\Pages\EditDepartment;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Exports\DepartmentExporter;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
});

it('filters departments by faculty', function (): void {
    $department = Department::factory()->create();
    $other = Department::factory()->create();

    Livewire::test(ListDepartments::class)
        ->assertCanSeeTableRecords([$department, $other])
        ->filterTable('faculty_id', $department->faculty_id)
        ->assertCanSeeTableRecords([$department])
        ->assertCanNotSeeTableRecords([$other]);
});

it('creates a department in a faculty with its translations', function (): void {
    $faculty = Faculty::factory()->create();

    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'faculty_id' => $faculty->id,
            'code' => 'FST-09',
            'sort_order' => 9,
            'is_active' => true,
            'name' => ['ar' => 'قسم الهندسة المدنية', 'fr' => 'Département de génie civil', 'en' => null],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $department = Department::query()->where('code', 'FST-09')->sole();

    expect($department->faculty_id)->toBe($faculty->id)
        ->and($department->getTranslations('name'))->toBe(['ar' => 'قسم الهندسة المدنية', 'fr' => 'Département de génie civil'])
        ->and($department->slug)->toBe('departement-de-genie-civil');
});

it('requires a faculty and the Arabic name', function (): void {
    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'faculty_id' => null,
            'name' => ['ar' => null, 'fr' => null, 'en' => 'Department'],
        ])
        ->call('create')
        ->assertHasFormErrors(['faculty_id' => 'required', 'name.ar' => 'required']);
});

it('does not delete a department that still has members', function (): void {
    $department = Department::factory()->create();
    createUser(Role::Student, [], ['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);
    $empty = Department::factory()->create();

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->assertActionDisabled(DeleteAction::class);

    Livewire::test(ListDepartments::class)
        ->callAction(TestAction::make('delete')->table($empty));

    $this->assertModelExists($department);
    $this->assertModelMissing($empty);
});

it('offers an export of the departments', function (): void {
    $fake = ExportAction::fake();

    Livewire::test(ListDepartments::class)
        ->callAction(ExportAction::class);

    $fake->assertDispatched(DepartmentExporter::class);
});
