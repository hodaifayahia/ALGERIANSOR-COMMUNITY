<?php

use App\Actions\Account\AccountDeletionRefused;
use App\Actions\Account\DeleteAccount;
use App\Enums\Role;
use App\Models\User;

/*
 * "Delete my account" (App\Actions\Account\DeleteAccount).
 */

it('soft-deletes the account, revokes its tokens and rotates its remember-me token', function (): void {
    $student = createUser(Role::Student);
    $student->createToken('mobile');
    $rememberToken = $student->getRememberToken();

    app(DeleteAccount::class)->handle($student);

    $this->assertSoftDeleted($student);

    $trashed = User::withTrashed()->findOrFail($student->id);

    expect($trashed->tokens()->count())->toBe(0)
        ->and($trashed->getRememberToken())->not->toBe($rememberToken);
});

it('refuses to delete the last active administrator', function (Closure $makeOtherAdmin): void {
    $admin = User::factory()->admin()->create();
    $makeOtherAdmin();

    expect(fn () => app(DeleteAccount::class)->handle($admin))
        ->toThrow(AccountDeletionRefused::class, __('privacy.delete.last_admin.body'));

    $this->assertNotSoftDeleted($admin);
})->with([
    'no other administrator' => [fn (): null => null],
    'the other administrator is suspended' => [fn (): User => User::factory()->admin()->suspended()->create()],
    'the other administrator is pending' => [fn (): User => User::factory()->admin()->pending()->create()],
    'the other administrator is deleted' => [fn (): bool => (bool) User::factory()->admin()->create()->delete()],
]);

it('deletes an administrator while another administrator stays active', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    app(DeleteAccount::class)->handle($admin);

    $this->assertSoftDeleted($admin);
});

it('only treats administrators as the last administrator', function (): void {
    $mediaCellMember = createUser(Role::MediaCell);

    expect(app(DeleteAccount::class)->isLastActiveAdministrator($mediaCellMember))->toBeFalse();
});
