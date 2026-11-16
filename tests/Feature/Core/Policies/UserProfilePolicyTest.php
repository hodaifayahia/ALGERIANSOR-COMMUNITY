<?php

use App\Enums\Role;
use App\Models\User;
use App\Models\UserProfile;

dataset('user profile policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('user profile policy abilities', [
    'viewAny' => ['viewAny', fn (): string => UserProfile::class],
    'create' => ['create', fn (): string => UserProfile::class],
    'view' => ['view', fn (): ?UserProfile => createUser(Role::Student)->profile],
    'update' => ['update', fn (): ?UserProfile => createUser(Role::Student)->profile],
]);

it('lets only administrators manage the profile of another member', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    $profile = $target();

    expect($profile)->not->toBeNull()
        ->and($actor()->can($ability, $profile))->toBe($granted);
})->with('user profile policy actors')->with('user profile policy abilities');

it('lets members view and update their own profile', function (): void {
    $student = createUser(Role::Student);
    $profile = $student->profile;

    expect($profile)->toBeInstanceOf(UserProfile::class)
        ->and($student->can('view', $profile))->toBeTrue()
        ->and($student->can('update', $profile))->toBeTrue();
});

it('never deletes a profile on its own, administrators included', function (Closure $actor): void {
    $student = createUser(Role::Student);

    expect($actor($student)->can('delete', $student->profile))->toBeFalse();
})->with([
    'administrator' => [fn (): User => createUser(Role::Admin)],
    'owner' => [fn (User $owner): User => $owner],
]);
