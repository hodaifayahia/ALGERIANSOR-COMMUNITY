<?php

use App\Enums\Role;
use App\Models\Faculty;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

dataset('activity policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

it('lets administrators read the activity log', function (Closure $actor, bool $granted): void {
    Faculty::factory()->create();
    $user = $actor();
    $activity = Activity::query()->firstOrFail();

    expect($user->can('viewAny', Activity::class))->toBe($granted)
        ->and($user->can('view', $activity))->toBe($granted);
})->with('activity policy actors');

it('keeps the activity log read-only for everyone', function (Closure $actor): void {
    Faculty::factory()->create();
    $user = $actor();
    $activity = Activity::query()->firstOrFail();

    expect($user->can('create', Activity::class))->toBeFalse()
        ->and($user->can('update', $activity))->toBeFalse()
        ->and($user->can('delete', $activity))->toBeFalse()
        ->and($user->can('deleteAny', Activity::class))->toBeFalse();
})->with('activity policy actors');
