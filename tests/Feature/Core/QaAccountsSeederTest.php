<?php

use App\Enums\AcademicLevel;
use App\Enums\PartnerApplicationStatus;
use App\Enums\Role;
use App\Models\PartnerApplication;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\QaAccountsSeeder;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

/*
 * The QA accounts (docs/qa/ACCOUNTS.md): seeded in the `qa` environment only, on top of the demo accounts, idempotent;
 * a student per level boundary (L1, M2), an admin with a known two-factor secret and a pending partner application.
 */

it('seeds the demo content in the qa environment too', function (): void {
    expect(DemoUserSeeder::ENVIRONMENTS)->toContain('qa');
});

it('seeds the QA accounts once, in the qa environment only', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    (new QaAccountsSeeder)->run();

    expect(User::withoutInstitutionScope()->whereIn('email', array_values(QaAccountsSeeder::ACCOUNTS))->count())->toBe(0);

    app()->detectEnvironment(fn (): string => 'qa');
    (new QaAccountsSeeder)->run();
    (new QaAccountsSeeder)->run();

    $l1 = User::withoutInstitutionScope()->where('email', QaAccountsSeeder::ACCOUNTS['student_l1'])->sole();
    $m2 = User::withoutInstitutionScope()->where('email', QaAccountsSeeder::ACCOUNTS['student_m2'])->sole();
    $admin = User::withoutInstitutionScope()->where('email', QaAccountsSeeder::ACCOUNTS['admin_2fa'])->sole();

    expect($l1->hasRole(Role::Student->value))->toBeTrue()
        ->and($l1->profile?->level)->toBe(AcademicLevel::L1)
        ->and($m2->profile?->level)->toBe(AcademicLevel::M2)
        ->and($admin->hasRole(Role::Admin->value))->toBeTrue()
        ->and($admin->institution_id)->toBeNull()
        ->and(Fortify::currentEncrypter()->decrypt($admin->two_factor_secret))->toBe(QaAccountsSeeder::TWO_FACTOR_SECRET)
        ->and(PartnerApplication::query()->where('contact_email', QaAccountsSeeder::ACCOUNTS['pending_partner'])->sole()->status)
        ->toBe(PartnerApplicationStatus::Pending);
});

it('documents a two-factor secret the authenticator provider accepts', function (): void {
    $provider = app(TwoFactorAuthenticationProvider::class);
    $code = app(Google2FA::class)->getCurrentOtp(QaAccountsSeeder::TWO_FACTOR_SECRET);

    expect($provider->verify(QaAccountsSeeder::TWO_FACTOR_SECRET, $code))->toBeTrue();
});
