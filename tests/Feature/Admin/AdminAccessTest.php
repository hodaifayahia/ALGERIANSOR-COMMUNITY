<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Cause;
use App\Models\Department;
use App\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Every admin resource page opens for administrators and stays closed to teachers, students
 * (sent back to their own panel) and media-cell members (no member/academic permissions).
 */

dataset('admin pages', [
    'users index' => [fn (): string => UserResource::getUrl('index')],
    'users create' => [fn (): string => UserResource::getUrl('create')],
    'users view' => [fn (): string => UserResource::getUrl('view', ['record' => createUser(Role::Teacher)])],
    'users edit' => [fn (): string => UserResource::getUrl('edit', ['record' => createUser(Role::Student)])],
    'faculties index' => [fn (): string => FacultyResource::getUrl('index')],
    'faculties create' => [fn (): string => FacultyResource::getUrl('create')],
    'faculties view' => [fn (): string => FacultyResource::getUrl('view', ['record' => Department::factory()->create()->faculty])],
    'faculties edit' => [fn (): string => FacultyResource::getUrl('edit', ['record' => Department::factory()->create()->faculty])],
    'departments index' => [fn (): string => DepartmentResource::getUrl('index')],
    'departments create' => [fn (): string => DepartmentResource::getUrl('create')],
    'departments edit' => [fn (): string => DepartmentResource::getUrl('edit', ['record' => Department::factory()->create()])],
    'causes index' => [fn (): string => CauseResource::getUrl('index')],
    'causes create' => [fn (): string => CauseResource::getUrl('create')],
    'causes edit' => [fn (): string => CauseResource::getUrl('edit', ['record' => Cause::factory()->create()])],
    'activity log' => [fn (): string => ActivityResource::getUrl('index')],
    'roles index' => [fn (): string => RoleResource::getUrl('index')],
    'roles view' => [fn (): string => RoleResource::getUrl('view', ['record' => RoleModel::findByName(Role::Teacher->value)])],
    'roles edit' => [fn (): string => RoleResource::getUrl('edit', ['record' => RoleModel::findByName(Role::Teacher->value)])],
]);

it('renders every admin page for administrators', function (Closure $url): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->get($url())->assertOk();
})->with('admin pages');

it('sends teachers and students back to their own panel', function (Role $role, string $panel, Closure $url): void {
    $member = createUser($role);

    $this->actingAs($member)->get($url())->assertRedirect(url("/{$panel}"));
})->with([
    'teacher' => [Role::Teacher, 'teacher'],
    'student' => [Role::Student, 'student'],
])->with('admin pages');

it('forbids the admin pages to media cell members', function (Closure $url): void {
    $member = createUser(Role::MediaCell);

    $this->actingAs($member)->get($url())->assertForbidden();
})->with('admin pages');

it('hides the admin resources from the media cell navigation', function (): void {
    $member = createUser(Role::MediaCell);

    $this->actingAs($member)
        ->get('/admin')
        ->assertOk()
        ->assertDontSee(UserResource::getUrl('index'), false)
        ->assertDontSee(FacultyResource::getUrl('index'), false)
        ->assertDontSee(ActivityResource::getUrl('index'), false);
});

it('redirects guests to the sign-in page', function (): void {
    $this->get(UserResource::getUrl('index'))->assertRedirect(route('login'));
});
