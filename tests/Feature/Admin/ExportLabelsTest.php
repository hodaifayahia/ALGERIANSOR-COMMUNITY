<?php

use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/*
 * Header export buttons have no table to take the plural label from: without an explicit label, Filament falls back
 * to Str::plural() of the singular, which appends an English "s" to Arabic words ("تصدير مستخدمs").
 */

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
});

it('labels the header export button with the plural of the resource', function (string $page, string $pluralKey): void {
    Livewire::test($page)
        ->assertActionHasLabel(TestAction::make('export'), __('filament-actions::export.label', ['label' => __($pluralKey)]));
})->with([
    'members' => [ListUsers::class, 'models.user.plural'],
    'faculties' => [ListFaculties::class, 'models.faculty.plural'],
    'departments' => [ListDepartments::class, 'models.department.plural'],
    'causes' => [ListCauses::class, 'models.cause.plural'],
]);

it('labels the activity log export with the plural of the resource', function (): void {
    Livewire::test(ListActivities::class)
        ->assertActionHasLabel(TestAction::make('export'), __('filament-actions::export.label', ['label' => ActivityResource::getPluralModelLabel()]));
});
