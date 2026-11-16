<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * GET /dashboard (dashboard, Fortify's home): sends each member to User::homeUrl().
 */

it('sends members to the panel of their role', function (Closure $makeMember, string $panelPath): void {
    $this->actingAs($makeMember())
        ->get(route('dashboard'))
        ->assertRedirect($panelPath);
})->with([
    'admin' => [fn (): User => createUser(Role::Admin), '/admin'],
    'teacher' => [fn (): User => createUser(Role::Teacher), '/teacher'],
    'student' => [fn (): User => createUser(Role::Student), '/student'],
    'staff' => [fn (): User => createStaff(), '/student'],
    'media cell only' => [fn (): User => tap(User::factory()->create())->assignRole(Role::MediaCell->value), '/admin'],
]);

it('sends verified accounts awaiting approval to the pending page', function (): void {
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)->get(route('dashboard'))->assertRedirect(route('account.pending'));
});

it('sends unverified accounts to the verification notice', function (): void {
    if (! Route::has('verification.notice')) {
        Route::get('/email/verify', fn (): string => 'verify')->middleware('web')->name('verification.notice');
        Route::getRoutes()->refreshNameLookups();
    }

    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

it('sends blocked accounts and members without a role to the home page', function (Closure $makeMember): void {
    $this->actingAs($makeMember())->get(route('dashboard'))->assertRedirect(url('/'));
})->with([
    'suspended' => [fn (): User => User::factory()->suspended()->student()->create()],
    'no role' => [fn (): User => User::factory()->create()],
]);

it('sends guests to the login page', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
