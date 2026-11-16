<?php

use App\Enums\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

/*
 * Teacher and student panels: members finish the onboarding before using the rest of the panel.
 */

it('sends members who have not finished the onboarding to the onboarding page', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())
        ->get("/{$panel}")
        ->assertRedirect(route("filament.{$panel}.pages.onboarding"));
})->with([
    'teacher' => [fn (): User => User::factory()->teacher()->notOnboarded()->create(), 'teacher'],
    'student' => [fn (): User => User::factory()->student()->notOnboarded()->create(), 'student'],
    'staff' => [fn (): User => User::factory()->staff()->notOnboarded()->create(), 'student'],
]);

it('keeps the account pages reachable during the onboarding', function (string $page): void {
    $student = User::factory()->student()->notOnboarded()->create();

    $this->actingAs($student)->get("/student/{$page}")->assertOk();
})->with(['onboarding', 'profile', 'security', 'privacy']);

it('lets members who have not finished the onboarding sign out', function (): void {
    $teacher = User::factory()->teacher()->notOnboarded()->create();

    $this->actingAs($teacher)->post(route('filament.teacher.auth.logout'))->assertRedirect();

    $this->assertGuest();
});

it('explains the redirect when a member opens another page of the panel', function (): void {
    $panel = Filament::getPanel('student');
    Route::middleware([...$panel->getMiddleware(), ...$panel->getAuthMiddleware()])
        ->get('/student/__tests/other-page', fn (): string => 'other page')
        ->name('filament.student.pages.tests-other-page');
    Route::getRoutes()->refreshNameLookups();
    $student = User::factory()->student()->notOnboarded()->create();

    $this->actingAs($student)
        ->withHeader('Sec-Fetch-Dest', 'document')
        ->followingRedirects()
        ->get('/student/__tests/other-page')
        ->assertOk()
        ->assertSee(__('asr.access.onboarding_required', [], 'ar'))
        ->assertSee(__('onboarding.welcome.heading', [], 'ar'));
});

it('lands on the onboarding page without a warning when opening the dashboard', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();

    $this->actingAs($student)
        ->withHeader('Sec-Fetch-Dest', 'document')
        ->followingRedirects()
        ->get('/student')
        ->assertOk()
        ->assertSee(__('onboarding.welcome.heading', [], 'ar'))
        ->assertDontSee(__('asr.access.onboarding_required', [], 'ar'));
});

it('lets members who finished the onboarding use their panel', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())->get("/{$panel}")->assertOk();
})->with([
    'teacher' => [fn (): User => createUser(Role::Teacher), 'teacher'],
    'student' => [fn (): User => createUser(Role::Student), 'student'],
]);

it('never sends members of the admin panel to the onboarding', function (Closure $makeMember): void {
    $this->actingAs($makeMember())->get('/admin')->assertOk();
})->with([
    'administrator' => [fn (): User => User::factory()->admin()->withTwoFactor()->notOnboarded()->create()],
    'media cell member' => [fn (): User => User::factory()->student()->mediaCell()->notOnboarded()->create()],
]);

it('closes the onboarding page in the admin panel', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get('/admin/onboarding')->assertForbidden();
});
