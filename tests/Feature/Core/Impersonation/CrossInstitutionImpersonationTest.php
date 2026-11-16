<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\Activity;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use STS\FilamentImpersonate\Facades\Impersonation;

/*
 * Impersonation across institutions (contract D19): leaving an impersonation looks the impersonator up by key
 * through the unscoped asr-eloquent provider, so a national admin comes back from a member of any institution
 * (or a partner) and an institution admin from a member of their own institution; both audit entries are written.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('lets a national admin impersonate a member of another institution or a partner and come back', function (Closure $makeTarget): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $target = $makeTarget();
    $this->actingAs($admin);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('impersonate')->table($target))
        ->assertRedirect($target->homeUrl());

    expect(auth()->id())->toBe($target->id)
        ->and(Impersonation::isImpersonating())->toBeTrue();

    $this->get(route('filament-impersonate.leave'))->assertRedirect();

    expect(auth()->id())->toBe($admin->id)
        ->and(CurrentInstitution::instance()->mode())->toBe(InstitutionMode::Unrestricted)
        ->and(Activity::query()->forSubject($target)->where('event', 'impersonation_started')->exists())->toBeTrue()
        ->and(Activity::query()->forSubject($target)->where('event', 'impersonation_ended')->sole()->causer_id)->toBe($admin->id);
})->with([
    'student of another institution' => [fn (): User => createUser(Role::Student, ['institution_id' => createInstitution()->id])],
    'partner' => [fn (): User => createUser(Role::Partner)],
]);

it('lets an institution admin impersonate a member of their institution and come back', function (): void {
    $administrator = User::factory()->institutionAdmin()->withTwoFactor()->create();
    $student = createUser(Role::Student);
    $this->actingAs($administrator);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('impersonate')->table($student))
        ->assertRedirect($student->homeUrl());

    expect(auth()->id())->toBe($student->id);

    $this->get(route('filament-impersonate.leave'))->assertRedirect();

    expect(auth()->id())->toBe($administrator->id)
        ->and(CurrentInstitution::instance()->id())->toBe(primaryInstitution()->id)
        ->and(Activity::query()->forSubject($student)->where('event', 'impersonation_ended')->sole()->institution_id)->toBe(primaryInstitution()->id);
});

it('refuses an institution admin the impersonation of a member of another institution', function (): void {
    $administrator = User::factory()->institutionAdmin()->withTwoFactor()->create();
    $foreignStudent = createUser(Role::Student, ['institution_id' => createInstitution()->id]);

    expect($administrator->can('impersonate', $foreignStudent))->toBeFalse();

    $this->actingAs($administrator);

    expect(User::query()->whereKey($foreignStudent->id)->exists())->toBeFalse();
});
