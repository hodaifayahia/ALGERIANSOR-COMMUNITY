<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

/**
 * Register a named route for the duration of the test when the application does not provide it yet.
 */
function coreEnsureNamedRoute(string $name, string $uri): void
{
    if (Route::has($name)) {
        return;
    }

    Route::get($uri, fn (): string => $name)->name($name);
    Route::getRoutes()->refreshNameLookups();
}

/**
 * Unregister a named route for the duration of the test (the application always provides it), so the
 * fallback used when a feature that registers it is switched off can be exercised.
 */
function coreWithoutNamedRoute(string $name): void
{
    $routes = new RouteCollection;

    foreach (Route::getRoutes() as $route) {
        if ($route->getName() !== $name) {
            $routes->add($route);
        }
    }

    Route::setRoutes($routes);
}

it('sends members to the panel of their role', function (Closure $makeUser, string $panel): void {
    $expected = Filament::getPanel($panel)?->getUrl();

    expect($expected)->not->toBeNull()
        ->and($makeUser()->homeUrl())->toBe($expected)
        ->and($expected)->toEndWith('/'.$panel);
})->with([
    'admin' => [fn () => createUser(Role::Admin), 'admin'],
    'institution admin' => [fn () => createUser(Role::InstitutionAdmin), 'admin'],
    'partner' => [fn () => createUser(Role::Partner), 'partner'],
    'alumni' => [fn () => User::factory()->alumni()->create(), 'student'],
    'teacher' => [fn () => createUser(Role::Teacher), 'teacher'],
    'student' => [fn () => createUser(Role::Student), 'student'],
    'staff' => [fn () => createStaff(), 'student'],
    'student in the media cell' => [fn () => createUser(Role::MediaCell), 'student'],
    'media cell only' => [fn () => tap(User::factory()->create())->assignRole(Role::MediaCell->value), 'admin'],
]);

it('sends unverified members to the verification notice', function (): void {
    coreEnsureNamedRoute('verification.notice', '/email/verify');

    $user = User::factory()->unverified()->student()->create();

    expect($user->homeUrl())->toBe(route('verification.notice'));
});

it('checks verification before the pending state', function (): void {
    coreEnsureNamedRoute('verification.notice', '/email/verify');
    coreEnsureNamedRoute('account.pending', '/account/pending');

    $teacher = User::factory()->unverified()->pending()->teacher()->create();

    expect($teacher->homeUrl())->toBe(route('verification.notice'));
});

it('sends pending accounts to the pending page', function (): void {
    coreEnsureNamedRoute('account.pending', '/account/pending');

    $teacher = User::factory()->pending()->teacher()->create();

    expect($teacher->homeUrl())->toBe(route('account.pending'));
});

it('falls back to the home page when the verification route is not registered', function (): void {
    coreWithoutNamedRoute('verification.notice');

    expect(Route::has('verification.notice'))->toBeFalse()
        ->and(User::factory()->unverified()->student()->create()->homeUrl())->toBe(url('/'));
});

it('falls back to the home page when the pending route is not registered', function (): void {
    coreWithoutNamedRoute('account.pending');

    expect(Route::has('account.pending'))->toBeFalse()
        ->and(User::factory()->pending()->teacher()->create()->homeUrl())->toBe(url('/'));
});

it('sends blocked accounts to the home page', function (Closure $makeUser): void {
    coreEnsureNamedRoute('verification.notice', '/email/verify');

    expect($makeUser()->homeUrl())->toBe(url('/'));
})->with([
    'suspended' => [fn () => createUser(Role::Student, ['status' => AccountStatus::Suspended])],
    'rejected' => [fn () => User::factory()->rejected()->teacher()->create()],
    'deleted' => [fn () => tap(createUser(Role::Teacher))->delete()],
    'suspended and unverified' => [fn () => User::factory()->suspended()->unverified()->student()->create()],
]);

it('sends members without a role to the home page', function (): void {
    expect(User::factory()->create()->homeUrl())->toBe(url('/'));
});
