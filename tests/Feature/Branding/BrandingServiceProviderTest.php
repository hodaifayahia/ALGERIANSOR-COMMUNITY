<?php

use App\Enums\Role;
use App\Models\User;

/*
 * App\Providers\BrandingServiceProvider: signing out of a panel leads to the public home page.
 */

it('sends members to the home page when they sign out of their panel', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())
        ->post(route("filament.{$panel}.auth.logout"))
        ->assertRedirect(url('/'));

    $this->assertGuest();
})->with([
    'admin' => [fn (): User => User::factory()->admin()->withTwoFactor()->create(), 'admin'],
    'teacher' => [fn (): User => createUser(Role::Teacher), 'teacher'],
    'student' => [fn (): User => createUser(Role::Student), 'student'],
]);
