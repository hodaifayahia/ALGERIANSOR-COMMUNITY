<?php

use App\Actions\Account\AccountDeletionRefused;
use App\Actions\Account\DeleteAccount;
use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\PartnerApplicationStatus;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;

/*
 * The account actions in a multi-institution platform (contract §7.4): the personal data export names the
 * institution, the graduation fields, the partner organisations and the partner application; the last national
 * administrator is counted platform-wide; the purge reaches every entry whatever the institution view.
 */

it('exports the institution and the graduation fields of an alumnus', function (): void {
    $alumnus = User::factory()->alumni(2024)->create();

    $export = app(ExportPersonalData::class)->handle($alumnus);

    expect($export)->toHaveKeys(['institution', 'organizations', 'partner_application'])
        ->and($export['institution'])->toBe(['code' => 'UGHARDAIA', 'name' => primaryInstitution()->name])
        ->and($export['profile'])->toMatchArray(['member_type' => 'alumni', 'graduation_year' => 2024])
        ->and($export['profile']['graduated_at'])->not->toBeNull()
        ->and($export['organizations'])->toBe([])
        ->and($export['partner_application'])->toBeNull();
});

it('exports the organisations and the partner application of a partner', function (): void {
    $organization = Organization::factory()->create(['name' => ['ar' => 'جمعية تجريبية', 'fr' => 'Association de démo', 'en' => 'Demo association']]);
    $partner = User::factory()->partner($organization)->create(['email' => 'contact@example.com']);
    PartnerApplication::factory()->approved($organization, $partner)->create(['contact_email' => 'contact@example.com', 'message' => 'Bonjour']);
    PartnerApplication::factory()->create(['contact_email' => 'someone-else@example.com']);

    app()->setLocale('fr');
    $export = app(ExportPersonalData::class)->handle($partner->refresh());

    expect($export['institution'])->toBeNull()
        ->and($export['profile'])->toBeNull()
        ->and($export['organizations'])->toHaveCount(1)
        ->and($export['organizations'][0])->toMatchArray([
            'name' => 'Association de démo',
            'type' => $organization->type->value,
            'role' => 'owner',
        ])
        ->and($export['partner_application'])->toMatchArray([
            'status' => PartnerApplicationStatus::Approved->value,
            'contact_email' => 'contact@example.com',
            'message' => 'Bonjour',
        ]);
});

it('exports the activity of a member whatever the institution view', function (): void {
    $institution = createInstitution();
    $student = createUser(Role::Student, ['institution_id' => $institution->id]);
    $student->update(['name' => 'Amina Benaissa']);
    $entries = Activity::query()->withoutGlobalScopes()->where('subject_type', $student->getMorphClass())->where('subject_id', $student->id)->count();

    $export = CurrentInstitution::instance()->runFor(primaryInstitution(), fn (): array => app(ExportPersonalData::class)->handle($student));

    expect($entries)->toBeGreaterThan(0)
        ->and($export['activity'])->toHaveCount($entries)
        ->and($export['institution']['code'])->toBe($institution->code);
});

it('counts the national administrators platform-wide, even while switched to one institution', function (): void {
    $admin = createUser(Role::Admin);
    createUser(Role::Admin);

    $isLast = CurrentInstitution::instance()->runFor(primaryInstitution(), fn (): bool => app(DeleteAccount::class)->isLastActiveAdministrator($admin));

    expect($isLast)->toBeFalse();
});

it('does not let institution administrators stand in for the last national administrator', function (): void {
    $admin = createUser(Role::Admin);
    createUser(Role::InstitutionAdmin);

    expect(fn () => app(DeleteAccount::class)->handle($admin))
        ->toThrow(AccountDeletionRefused::class);

    $this->assertNotSoftDeleted($admin);
});

it('lets an institution administrator delete their own account', function (): void {
    $administrator = createUser(Role::InstitutionAdmin);

    expect(app(DeleteAccount::class)->isLastActiveAdministrator($administrator))->toBeFalse();

    app(DeleteAccount::class)->handle($administrator);

    $this->assertSoftDeleted($administrator);
});

it('purges an account of another institution with every entry about it', function (): void {
    $institution = createInstitution();
    $student = createUser(Role::Student, ['institution_id' => $institution->id]);
    $student->update(['name' => 'Amina Benaissa']);
    $student->delete();

    CurrentInstitution::instance()->runFor(primaryInstitution(), function () use ($student): void {
        app(PurgeDeletedAccount::class)->handle(User::withoutInstitutionScope()->withTrashed()->findOrFail($student->id));
    });

    expect(User::withoutInstitutionScope()->withTrashed()->whereKey($student->id)->exists())->toBeFalse()
        ->and(Activity::query()->withoutGlobalScopes()->where('subject_type', $student->getMorphClass())->where('subject_id', $student->id)->exists())->toBeFalse();
});
