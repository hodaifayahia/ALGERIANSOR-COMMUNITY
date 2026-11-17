<?php

use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\Role;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Permissions of the `communication` and `activities` groups (Phases 5-6 contract §5.4), the matrix, and the privacy
 * wiring of the campus erasers (§10).
 */

it('gives administrators the campus permissions and teachers and students none', function (): void {
    $groups = config('asr-permissions.groups');
    $institutionAdmin = RoleModel::findByName(Role::InstitutionAdmin->value)->permissions->pluck('name');

    expect($groups['communication'])->toContain('Create:Announcement', 'View:ManageMessagingSettings')
        ->and($groups['activities'])->toContain('Update:Event', 'DeleteAny:Initiative')
        ->and($institutionAdmin)->toContain('Update:Event', 'Create:Announcement', 'Restore:Initiative')
        ->and($institutionAdmin)->not->toContain('View:ManageMessagingSettings')
        ->and(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('View:ManageMessagingSettings'))->toBeTrue()
        ->and(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Student->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Partner->value)->permissions->pluck('name')->filter(fn (string $name): bool => str_contains($name, 'Event') || str_contains($name, 'Announcement')))->toBeEmpty();
});

it('keeps docs/permissions.md in sync with the config', function (): void {
    expect(Artisan::call('asr:permissions-matrix', ['--check' => true]))->toBe(0);
});

it('exports and purges the campus data of a member', function (): void {
    $world = CampusWorld::create();
    $student = $world->shared['a'];

    $export = app(ExportPersonalData::class)->handle($student);

    expect($export)->toHaveKeys(['messaging', 'announcements', 'events', 'volunteering']);

    $conversation = Conversation::factory()->direct($world->teacher['a'], $student)->create();
    $student->delete();
    app(PurgeDeletedAccount::class)->handle($student);

    expect(User::withTrashed()->whereKey($student->id)->exists())->toBeFalse()
        ->and($conversation->participants()->where('user_id', $student->id)->exists())->toBeFalse()
        ->and($world->event['a']->registrations()->where('user_id', $student->id)->exists())->toBeFalse()
        ->and($world->initiative['a']->volunteers()->where('user_id', $student->id)->exists())->toBeFalse();
});
