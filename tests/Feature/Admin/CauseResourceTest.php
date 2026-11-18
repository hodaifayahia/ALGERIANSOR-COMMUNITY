<?php

use App\Filament\Admin\Resources\Causes\Pages\CreateCause;
use App\Filament\Admin\Resources\Causes\Pages\EditCause;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Exports\CauseExporter;
use App\Models\Cause;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
});

it('creates a cause with its colour, SDG number, icon and translations', function (): void {
    Livewire::test(CreateCause::class)
        ->fillForm([
            'sdg_number' => 6,
            'color' => '#26BDE2',
            'icon' => 'OutlinedBeaker',
            'sort_order' => 6,
            'is_active' => true,
            'name' => ['ar' => 'المياه النظيفة والنظافة الصحية', 'fr' => 'Eau propre et assainissement', 'en' => 'Clean water and sanitation'],
            'description' => ['ar' => 'ضمان توفر المياه وخدمات الصرف الصحي للجميع.', 'fr' => null, 'en' => null],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cause = Cause::query()->where('sdg_number', 6)->sole();

    expect($cause)
        ->color->toBe('#26BDE2')
        ->icon->toBe('OutlinedBeaker')
        ->slug->toBe('clean-water-and-sanitation')
        ->and($cause->getTranslations('name'))->toEqual([
            'ar' => 'المياه النظيفة والنظافة الصحية',
            'fr' => 'Eau propre et assainissement',
            'en' => 'Clean water and sanitation',
        ])
        ->and($cause->getTranslations('description'))->toBe(['ar' => 'ضمان توفر المياه وخدمات الصرف الصحي للجميع.']);
});

it('validates the SDG number, the colour and the Arabic name', function (array $data, array $errors): void {
    Cause::factory()->sdg(4)->create();

    Livewire::test(CreateCause::class)
        ->fillForm([
            'color' => '#C8892B',
            'name' => ['ar' => 'قضية', 'fr' => null, 'en' => null],
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors);
})->with([
    'SDG number already used' => [['sdg_number' => 4], ['sdg_number' => 'unique']],
    'SDG number out of range' => [['sdg_number' => 18], ['sdg_number' => 'max']],
    'colour that is not a hex code' => [['color' => 'red'], ['color']],
    'missing Arabic name' => [['name' => ['ar' => null, 'fr' => 'Cause', 'en' => null]], ['name.ar' => 'required']],
]);

it('updates a cause', function (): void {
    $cause = Cause::factory()->create();

    Livewire::test(EditCause::class, ['record' => $cause->getRouteKey()])
        ->fillForm(['color' => '#1F6F4A', 'is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($cause->refresh())
        ->color->toBe('#1F6F4A')
        ->is_active->toBeFalse();
});

it('filters SDG and local causes', function (): void {
    $sdg = Cause::factory()->sdg(13)->create();
    $local = Cause::factory()->create();

    Livewire::test(ListCauses::class)
        ->filterTable('sdg', true)
        ->assertCanSeeTableRecords([$sdg])
        ->assertCanNotSeeTableRecords([$local])
        ->filterTable('sdg', false)
        ->assertCanSeeTableRecords([$local])
        ->assertCanNotSeeTableRecords([$sdg]);
});

it('deletes a cause', function (): void {
    $cause = Cause::factory()->create();

    Livewire::test(ListCauses::class)
        ->callAction(TestAction::make('delete')->table($cause));

    $this->assertModelMissing($cause);
});

it('offers an export of the causes', function (): void {
    $fake = ExportAction::fake();

    Livewire::test(ListCauses::class)
        ->callAction(ExportAction::class);

    $fake->assertDispatched(CauseExporter::class);
});
