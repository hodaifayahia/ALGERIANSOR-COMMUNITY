<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates an active national administrator', function (): void {
    $this->artisan('asr:create-admin', [
        '--name' => 'Admin ASR',
        '--email' => 'Owner@Example.com',
        '--password' => 'a-long-secret-123',
    ])->assertSuccessful();

    $user = User::query()->where('email', 'owner@example.com')->sole();

    expect($user->hasRole(Role::Admin->value))->toBeTrue()
        ->and($user->status)->toBe(AccountStatus::Active)
        ->and($user->institution_id)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->onboarded_at)->not->toBeNull()
        ->and(Hash::check('a-long-secret-123', $user->password))->toBeTrue();
});

it('prompts for missing values', function (): void {
    $this->artisan('asr:create-admin')
        ->expectsQuestion('Full name', 'Admin ASR')
        ->expectsQuestion('Full name in Arabic', 'مدير المنصة')
        ->expectsQuestion('E-mail address', 'prompted@example.com')
        ->expectsQuestion('Password (at least 12 characters)', 'a-long-secret-123')
        ->assertSuccessful();

    expect(User::query()->where('email', 'prompted@example.com')->exists())->toBeTrue();
});

it('rejects a short password, an invalid e-mail and a duplicate e-mail', function (array $options): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('asr:create-admin', $options + ['--name' => 'Admin ASR'])->assertFailed();

    expect(User::query()->role(Role::Admin->value)->count())->toBe(0);
})->with([
    'short password' => [['--email' => 'new@example.com', '--password' => 'short']],
    'invalid e-mail' => [['--email' => 'not-an-email', '--password' => 'a-long-secret-123']],
    'duplicate e-mail' => [['--email' => 'taken@example.com', '--password' => 'a-long-secret-123']],
]);
