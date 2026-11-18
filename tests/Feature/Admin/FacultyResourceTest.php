<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Faculties\Pages\ViewFaculty;
use App\Filament\Admin\Resources\Faculties\RelationManagers\DepartmentsRelationManager;
use App\Filament\Exports\FacultyExporter;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
});

it('creates a faculty with its Arabic, French and English names', function (): void {
    Livewire::test(CreateFaculty::class)
        ->fillForm([
            'code' => 'FSNV',
            'sort_order' => 4,
            'is_active' => true,
            'name' => [
                'ar' => 'كلية علوم الطبيعة والحياة',
                'fr' => 'Faculté des sciences de la nature et de la vie',
                'en' => 'Faculty of Natural and Life Sciences',
            ],
            'short_name' => ['ar' => 'علوم الطبيعة والحياة', 'fr' => null, 'en' => null],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $faculty = Faculty::query()->where('code', 'FSNV')->sole();

    expect($faculty->getTranslations('name'))->toEqual([
        'ar' => 'كلية علوم الطبيعة والحياة',
        'fr' => 'Faculté des sciences de la nature et de la vie',
        'en' => 'Faculty of Natural and Life Sciences',
    ])
        ->and($faculty->getTranslations('short_name'))->toBe(['ar' => 'علوم الطبيعة والحياة'])
        ->and($faculty->slug)->toBe('faculte-des-sciences-de-la-nature-et-de-la-vie')
        ->and($faculty->sort_order)->toBe(4);
});

it('requires the Arabic name and a unique code', function (): void {
    Faculty::factory()->create(['code' => 'FSECG']);

    Livewire::test(CreateFaculty::class)
        ->fillForm([
            'code' => 'FSECG',
            'name' => ['ar' => null, 'fr' => 'Faculté', 'en' => null],
        ])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique', 'name.ar' => 'required']);
});

it('updates the translations of a faculty and keeps its slug', function (): void {
    $faculty = Faculty::factory()->create();
    $slug = $faculty->slug;

    Livewire::test(EditFaculty::class, ['record' => $faculty->getRouteKey()])
        ->assertSchemaStateSet(['name.ar' => $faculty->getTranslation('name', 'ar')])
        ->fillForm([
            'name' => ['ar' => 'كلية الحقوق', 'fr' => 'Faculté de droit', 'en' => 'Faculty of Law'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($faculty->refresh()->getTranslations('name'))->toEqual(['ar' => 'كلية الحقوق', 'fr' => 'Faculté de droit', 'en' => 'Faculty of Law'])
        ->and($faculty->slug)->toBe($slug);
});

it('searches faculties in every language', function (): void {
    $economics = Faculty::factory()->create([
        'name' => ['ar' => 'كلية العلوم الاقتصادية', 'fr' => 'Faculté des sciences économiques', 'en' => 'Faculty of Economic Sciences'],
        'short_name' => ['ar' => 'الاقتصاد', 'fr' => 'Économie', 'en' => 'Economics'],
    ]);
    $law = Faculty::factory()->create([
        'name' => ['ar' => 'كلية الحقوق', 'fr' => 'Faculté de droit', 'en' => 'Faculty of Law'],
        'short_name' => ['ar' => 'الحقوق', 'fr' => 'Droit', 'en' => 'Law'],
    ]);

    Livewire::test(ListFaculties::class)
        ->searchTable('الاقتصادية')
        ->assertCanSeeTableRecords([$economics])
        ->assertCanNotSeeTableRecords([$law])
        ->searchTable('droit')
        ->assertCanSeeTableRecords([$law])
        ->assertCanNotSeeTableRecords([$economics]);
});

it('does not delete a faculty that still has departments', function (): void {
    $faculty = Department::factory()->create()->faculty;
    $empty = Faculty::factory()->create();

    Livewire::test(ListFaculties::class)
        ->assertActionVisible(TestAction::make('delete')->table($faculty))
        ->assertActionDisabled(TestAction::make('delete')->table($faculty))
        ->callAction(TestAction::make('delete')->table($empty));

    $this->assertModelExists($faculty);
    $this->assertModelMissing($empty);
});

it('does not delete a faculty that still has members', function (): void {
    $faculty = Faculty::factory()->create();
    createUser(Role::Student, [], ['faculty_id' => $faculty->id, 'department_id' => null]);

    Livewire::test(ViewFaculty::class, ['record' => $faculty->getRouteKey()])
        ->assertActionDisabled(DeleteAction::class);

    $this->assertModelExists($faculty);
});

it('skips faculties with departments in a bulk deletion', function (): void {
    $faculty = Department::factory()->create()->faculty;
    $empty = Faculty::factory()->create();

    Livewire::test(ListFaculties::class)
        ->selectTableRecords([$faculty->id, $empty->id])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    $this->assertModelExists($faculty);
    $this->assertModelMissing($empty);
});

it('lists and creates departments from the faculty page', function (): void {
    $department = Department::factory()->create();
    $faculty = $department->faculty;

    Livewire::test(DepartmentsRelationManager::class, ['ownerRecord' => $faculty, 'pageClass' => EditFaculty::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$department])
        ->callAction(TestAction::make(CreateAction::class)->table(), data: [
            'code' => 'FSNV-01',
            'sort_order' => 1,
            'is_active' => true,
            'name' => ['ar' => 'قسم البيولوجيا', 'fr' => 'Département de biologie', 'en' => 'Department of Biology'],
        ])
        ->assertHasNoFormErrors();

    $created = Department::query()->where('code', 'FSNV-01')->sole();

    expect($created->faculty_id)->toBe($faculty->id)
        ->and($created->getTranslations('name'))->toEqual(['ar' => 'قسم البيولوجيا', 'fr' => 'Département de biologie', 'en' => 'Department of Biology']);
});

it('keeps the departments tab read-only on the view page', function (): void {
    $faculty = Department::factory()->create()->faculty;

    Livewire::test(DepartmentsRelationManager::class, ['ownerRecord' => $faculty, 'pageClass' => ViewFaculty::class])
        ->assertActionHidden(TestAction::make(CreateAction::class)->table());
});

it('offers an export of the faculties', function (): void {
    $fake = ExportAction::fake();

    Livewire::test(ListFaculties::class)
        ->assertActionVisible(ExportAction::class)
        ->callAction(ExportAction::class);

    $fake->assertDispatched(FacultyExporter::class);
});

it('exports each translation in its own column', function (): void {
    $faculty = Faculty::factory()->create([
        'code' => 'FLL',
        'name' => ['ar' => 'كلية الآداب واللغات', 'fr' => 'Faculté des lettres et des langues'],
    ]);

    $row = FacultyExporter::test(['code' => 'Code', 'name_ar' => 'AR', 'name_fr' => 'FR', 'name_en' => 'EN', 'is_active' => 'Actif'], ['locale' => 'en'])
        ->export($faculty);

    expect($row)->toBe(['FLL', 'كلية الآداب واللغات', 'Faculté des lettres et des langues', null, 'Yes']);
});
