<?php

use App\Enums\Role;
use App\Models\User;
use App\Support\Help\HelpLinks;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * "Help" item of the panel user menus (Phase 11 contract §8.3): each role's guide, the help index otherwise.
 */

it('links the panel user menu to the role guide', function (Closure $member, string $panel, string $slug): void {
    actingAs($member());

    get('/'.$panel)
        ->assertOk()
        ->assertSeeText(__('navigation.pages.help'))
        ->assertSee('href="'.url('/help/'.$slug).'"', false);
})->with([
    'student' => [fn (): User => createUser(Role::Student), 'student', 'student'],
    'teacher' => [fn (): User => createUser(Role::Teacher), 'teacher', 'teacher'],
    // Administrators must have two-factor authentication to open the admin panel.
    'admin' => [fn (): User => User::factory()->admin()->withTwoFactor()->create(), 'admin', 'admin'],
    'institution admin' => [fn (): User => User::factory()->institutionAdmin()->withTwoFactor()->create(), 'admin', 'institution-admin'],
    'partner' => [fn (): User => createUser(Role::Partner), 'partner', 'partner'],
]);

it('links the help index for a media cell member without a primary role', function (): void {
    $member = createUser(Role::MediaCell);
    $member->removeRole(Role::Student->value);
    $member->refresh();

    expect($member->primaryRole())->toBeNull();

    actingAs($member);

    get('/admin')
        ->assertOk()
        ->assertSee('href="'.url('/help').'"', false);
});

it('uses the current locale and falls back to the index for guests', function (): void {
    app()->setLocale('fr');

    expect(HelpLinks::forUser(createUser(Role::Teacher)))->toBe(url('/fr/help/teacher'))
        ->and(HelpLinks::forUser(null))->toBe(url('/fr/help'));
});
