<?php

use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * The Institution model (contract §3.1, §4.2): the primary row created by the migrations, the backfill of the
 * academic tables, the registration rules (ADR-043), dependents, domain ownership, slugs, logo and the memoised id.
 */

it('creates the primary institution in the migrations with the Phase 1 registration defaults', function (): void {
    $primary = Institution::primary();

    expect($primary->code)->toBe(Institution::PRIMARY_CODE)
        ->and($primary->slug)->toBe('universite-de-ghardaia')
        ->and($primary->getTranslation('name', 'ar'))->toBe('جامعة غرداية')
        ->and($primary->getTranslation('name', 'fr'))->toBe('Université de Ghardaïa')
        ->and($primary->getTranslation('name', 'en'))->toBe('University of Ghardaïa')
        ->and($primary->getTranslation('city', 'fr'))->toBe('Ghardaïa')
        ->and($primary->website)->toBeNull()
        ->and($primary->email_domains)->toBe(['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'])
        ->and($primary->restrict_email_domains)->toBeFalse()
        ->and($primary->registration_open)->toBeTrue()
        ->and($primary->teachers_require_approval)->toBeTrue()
        ->and($primary->staff_require_approval)->toBeFalse()
        ->and($primary->is_active)->toBeTrue()
        ->and($primary->isPrimary())->toBeTrue()
        ->and($primary->uuid)->not->toBeEmpty();
});

it('copies the registration rules stored in the settings into the primary institution', function (): void {
    $migration = require database_path('migrations/2026_11_17_100000_create_institutions_table.php');

    // The settings migration of ADR-043 has already removed these rows: put back the Phase 1 values it reads.
    foreach (['restrict_email_domains' => true, 'staff_require_approval' => true, 'allowed_email_domains' => ['@Univ-Ghardaia.dz']] as $name => $value) {
        DB::table('settings')->updateOrInsert(
            ['group' => 'registration', 'name' => $name],
            ['locked' => false, 'payload' => json_encode($value)],
        );
    }

    expect($migration->registrationValues())->toBe([
        'email_domains' => ['univ-ghardaia.dz'],
        'restrict_email_domains' => true,
        'registration_open' => true,
        'teachers_require_approval' => true,
        'staff_require_approval' => true,
    ]);
});

it('backfills the primary institution everywhere except on national administrators and SDGs', function (): void {
    $migration = require database_path('migrations/2026_11_17_100001_add_institution_id_to_academic_tables.php');
    $student = createUser(Role::Student);
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['institution_id' => null])->save();
    $sdg = Cause::factory()->sdg(3)->create();
    $local = Cause::factory()->create();

    DB::table('users')->update(['institution_id' => null]);
    DB::table('user_profiles')->update(['institution_id' => null]);
    DB::table('causes')->update(['institution_id' => null]);

    $migration->backfill();

    expect(DB::table('users')->where('id', $student->id)->value('institution_id'))->toBe(primaryInstitution()->id)
        ->and(DB::table('user_profiles')->where('user_id', $student->id)->value('institution_id'))->toBe(primaryInstitution()->id)
        ->and(DB::table('users')->where('id', $admin->id)->value('institution_id'))->toBeNull()
        ->and(DB::table('user_profiles')->where('user_id', $admin->id)->value('institution_id'))->toBeNull()
        ->and(DB::table('causes')->where('id', $sdg->id)->value('institution_id'))->toBeNull()
        ->and(DB::table('causes')->where('id', $local->id)->value('institution_id'))->toBe(primaryInstitution()->id)
        ->and(DB::table('faculties')->whereNull('institution_id')->exists())->toBeFalse();
});

it('allows any e-mail address while domains are not restricted, else only the institution\'s exact domains', function (): void {
    $open = createInstitution(['email_domains' => ['univ-test.dz']]);
    $restricted = Institution::factory()->restrictedTo(['Univ-Test2.dz', '@univ-test2.edu.dz'])->create();

    expect($open->allowsEmail('anyone@gmail.com'))->toBeTrue()
        ->and($restricted->allowsEmail('amina@univ-test2.dz'))->toBeTrue()
        ->and($restricted->allowsEmail('Amina@UNIV-TEST2.DZ'))->toBeTrue()
        ->and($restricted->allowsEmail('amina@univ-test2.edu.dz'))->toBeTrue()
        ->and($restricted->allowsEmail('amina@sub.univ-test2.dz'))->toBeFalse()
        ->and($restricted->allowsEmail('amina@gmail.com'))->toBeFalse()
        ->and($restricted->allowsEmail('not-an-address'))->toBeFalse();
});

it('accepts registrations only while active and open', function (): void {
    expect(createInstitution()->acceptsRegistrations())->toBeTrue()
        ->and(Institution::factory()->inactive()->create()->acceptsRegistrations())->toBeFalse()
        ->and(Institution::factory()->closedToRegistrations()->create()->acceptsRegistrations())->toBeFalse()
        ->and(Institution::withoutGlobalScopes()->acceptingRegistrations()->count())->toBe(2);
});

it('requires approval per member type from the institution switches', function (): void {
    $institution = Institution::factory()->withApproval(teachers: false, staff: true)->create();

    expect($institution->requiresApprovalFor(MemberType::Teacher))->toBeFalse()
        ->and($institution->requiresApprovalFor(MemberType::Staff))->toBeTrue()
        ->and($institution->requiresApprovalFor(MemberType::Student))->toBeFalse()
        ->and($institution->requiresApprovalFor(MemberType::Alumni))->toBeFalse();
});

it('knows whether faculties, members or local causes still depend on it, whatever the viewer', function (): void {
    $empty = createInstitution();
    $withFaculty = createInstitution();
    $withMember = createInstitution();
    $withLocalCause = createInstitution();
    Faculty::factory()->forInstitution($withFaculty)->create();
    User::factory()->forInstitution($withMember)->create();
    Cause::factory()->forInstitution($withLocalCause)->create();
    Cause::factory()->sdg(5)->create();

    $this->actingAs(createUser(Role::InstitutionAdmin));

    expect($empty->hasDependents())->toBeFalse()
        ->and($withFaculty->hasDependents())->toBeTrue()
        ->and($withMember->hasDependents())->toBeTrue()
        ->and($withLocalCause->hasDependents())->toBeTrue()
        ->and(primaryInstitution()->hasDependents())->toBeTrue();
});

it('finds the owner of an e-mail domain without regard to case or scope', function (): void {
    $institution = createInstitution(['email_domains' => ['univ-oran.example']]);
    $this->actingAs(createUser(Role::Student));

    expect(Institution::ownerOfDomain('UNIV-ORAN.example')?->is($institution))->toBeTrue()
        ->and(Institution::ownerOfDomain('univ-ghardaia.dz')?->isPrimary())->toBeTrue()
        ->and(Institution::ownerOfDomain('unknown.example'))->toBeNull()
        ->and(Institution::ownerOfDomain(''))->toBeNull();
});

it('generates faculty slugs per institution', function (): void {
    $other = createInstitution();
    $name = ['ar' => 'كلية الطب', 'fr' => 'Faculté de médecine', 'en' => 'Faculty of Medicine'];

    $first = Faculty::factory()->create(['name' => $name]);
    $second = Faculty::factory()->forInstitution($other)->create(['name' => $name]);
    $third = Faculty::factory()->create(['name' => $name]);

    expect($first->slug)->toBe('faculte-de-medecine')
        ->and($second->slug)->toBe('faculte-de-medecine')
        ->and($third->slug)->toBe('faculte-de-medecine-1');
});

it('keeps the logo original private and publishes WebP conversions only', function (): void {
    $institution = createInstitution();
    $collection = $institution->getMediaCollection(Institution::LOGO_COLLECTION);

    expect($collection)->not->toBeNull()
        ->and($collection?->singleFile)->toBeTrue()
        ->and($collection?->diskName)->toBe('local')
        ->and($collection?->conversionsDiskName)->toBe('public')
        ->and($collection?->acceptsMimeTypes)->toBe(['image/jpeg', 'image/png', 'image/webp'])
        ->and($institution->logoUrl())->toBeNull();
});

it('memoises the primary id until an institution is saved', function (): void {
    Institution::flushPrimaryCache();
    $id = Institution::primaryId();

    DB::enableQueryLog();
    DB::flushQueryLog();

    expect(Institution::primaryId())->toBe($id)
        ->and(DB::getQueryLog())->toBe([]);

    createInstitution();
    DB::flushQueryLog();

    expect(Institution::primaryId())->toBe($id)
        ->and(DB::getQueryLog())->toHaveCount(1);
});

it('finds the primary institution from any institution view', function (): void {
    $other = createInstitution();
    $this->actingAs(createUser(Role::InstitutionAdmin, ['institution_id' => $other->id]));

    expect(Institution::primary()->code)->toBe(Institution::PRIMARY_CODE)
        ->and(Institution::primaryId())->toBe(Institution::withoutGlobalScopes()->where('code', Institution::PRIMARY_CODE)->value('id'));
});

it('protects the new system roles like the Phase 1 ones', function (): void {
    expect(RoleModel::query()->whereIn('name', [Role::InstitutionAdmin->value, Role::Partner->value])->count())->toBe(2);
});
