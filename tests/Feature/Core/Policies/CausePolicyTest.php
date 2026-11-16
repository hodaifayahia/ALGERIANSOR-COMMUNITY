<?php

use App\Enums\Role;
use App\Models\Cause;
use App\Models\User;

dataset('cause policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('cause policy abilities', [
    'viewAny' => ['viewAny', fn (): string => Cause::class],
    'create' => ['create', fn (): string => Cause::class],
    'deleteAny' => ['deleteAny', fn (): string => Cause::class],
    'view' => ['view', fn (): Cause => Cause::factory()->create()],
    'update' => ['update', fn (): Cause => Cause::factory()->create()],
    'delete' => ['delete', fn (): Cause => Cause::factory()->create()],
]);

it('grants cause abilities to administrators only', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    expect($actor()->can($ability, $target()))->toBe($granted);
})->with('cause policy actors')->with('cause policy abilities');
