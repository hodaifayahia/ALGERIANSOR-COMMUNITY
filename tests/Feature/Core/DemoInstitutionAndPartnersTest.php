<?php

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoInstitutionSeeder;
use Database\Seeders\DemoPartnerSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\Support\SeedData;
use Illuminate\Support\Facades\Hash;

/*
 * Demo content of Phase 2 (contract §4.5): a second, fictional institution proving per-institution uniqueness, the
 * showcase partner organisations (never public), a partner account and fictional applications. Local, testing and
 * demo environments only.
 */

it('seeds a second institution that reuses the faculty codes of the primary one', function (): void {
    $this->seed(DatabaseSeeder::class);

    $demo = Institution::withoutGlobalScopes()->where('code', DemoInstitutionSeeder::CODE)->sole();
    $faculties = Faculty::query()->with('departments')->where('institution_id', $demo->id)->get();

    expect($demo->email_domains)->toBe([DemoInstitutionSeeder::EMAIL_DOMAIN])
        ->and($demo->getTranslation('name', 'en'))->toBe('Demo University')
        ->and($faculties->pluck('code')->sort()->values()->all())->toBe(['FSECG', 'FST'])
        ->and($faculties->every(fn (Faculty $faculty): bool => $faculty->departments->count() === 2))->toBeTrue()
        ->and(Faculty::query()->where('institution_id', Institution::primaryId())->whereIn('code', ['FST', 'FSECG'])->count())->toBe(2)
        ->and(User::query()->where('institution_id', $demo->id)->role(Role::Student->value)->count())->toBe(DemoInstitutionSeeder::STUDENTS);

    $administrator = User::query()->where('email', DemoInstitutionSeeder::NAMED_ACCOUNTS['institution_admin'])->sole();
    $teacher = User::query()->where('email', DemoInstitutionSeeder::NAMED_ACCOUNTS['teacher'])->sole();

    expect($administrator->primaryRole())->toBe(Role::InstitutionAdmin)
        ->and($administrator->institution_id)->toBe($demo->id)
        ->and($teacher->primaryRole())->toBe(Role::Teacher)
        ->and($teacher->institution_id)->toBe($demo->id)
        ->and(Hash::check(DemoUserSeeder::PASSWORD, $administrator->password))->toBeTrue();
});

it('seeds one organisation per showcase item, never public', function (): void {
    $this->seed(DatabaseSeeder::class);

    $items = SeedData::list(SeedData::load(DemoPartnerSeeder::DATASET)['items']);
    $organizations = Organization::query()->ordered()->get();

    expect($organizations)->toHaveCount(count($items))
        ->and(Organization::query()->public()->count())->toBe(0);

    foreach ($items as $index => $item) {
        $organization = $organizations[$index];

        expect($organization->getTranslation('name', 'ar'))->toBe($item['name']['ar'])
            ->and($organization->getTranslation('short_name', 'fr'))->toBe($item['short_name']['fr'])
            ->and($organization->type)->toBe(OrganizationType::fromShowcase($item['type']))
            ->and($organization->tier)->toBe(PartnerTier::fromShowcase($item['tier']))
            ->and($organization->partnership_started_at?->toDateString())->toBe(now()->subDays($item['since_days_ago'])->toDateString())
            ->and($organization->website)->toBeNull()
            ->and($organization->email)->toBeNull()
            ->and($organization->phone)->toBeNull()
            ->and($organization->logoUrl())->toBeNull()
            ->and($organization->is_public)->toBeFalse();
    }
});

it('seeds the partner account and fictional applications', function (): void {
    $this->seed(DatabaseSeeder::class);

    $partner = User::query()->with('organizations')->where('email', DemoPartnerSeeder::PARTNER_EMAIL)->sole();
    $first = Organization::query()->ordered()->first();
    $second = Organization::query()->ordered()->skip(1)->first();
    $applications = PartnerApplication::query()->get();

    expect($partner->primaryRole())->toBe(Role::Partner)
        ->and($partner->institution_id)->toBeNull()
        ->and($partner->primaryOrganization()?->is($first))->toBeTrue()
        ->and(Hash::check(DemoUserSeeder::PASSWORD, $partner->password))->toBeTrue()
        ->and($applications)->toHaveCount(5)
        ->and($applications->where('status', PartnerApplicationStatus::Pending))->toHaveCount(3)
        ->and($applications->where('status', PartnerApplicationStatus::Rejected)->sole()->decision_note)->not->toBeEmpty()
        ->and($applications->where('status', PartnerApplicationStatus::Approved)->sole()->organization_id)->toBe($second?->id)
        ->and($applications->every(fn (PartnerApplication $application): bool => str_ends_with($application->contact_email, '@example.com')))->toBeTrue()
        ->and($applications->every(fn (PartnerApplication $application): bool => preg_match('/\((تجريبي|démo|demo)\)/u', $application->organization_name) === 1))->toBeTrue();
});

it('seeds the demo institution and partners only once', function (): void {
    $this->seed(DatabaseSeeder::class);
    $counts = [Institution::withoutGlobalScopes()->count(), Organization::query()->count(), PartnerApplication::query()->count()];

    $this->seed([DemoInstitutionSeeder::class, DemoPartnerSeeder::class]);

    expect([Institution::withoutGlobalScopes()->count(), Organization::query()->count(), PartnerApplication::query()->count()])->toBe($counts);
});

it('never seeds demo institutions or partners outside the demo environments', function (string $environment): void {
    $this->app->detectEnvironment(fn (): string => $environment);

    $this->app->make(DemoInstitutionSeeder::class)->run();
    $this->app->make(DemoPartnerSeeder::class)->run();

    expect(Institution::withoutGlobalScopes()->count())->toBe(1)
        ->and(Organization::query()->count())->toBe(0)
        ->and(PartnerApplication::query()->count())->toBe(0);
})->with(['production', 'staging']);

it('keeps the showcase dataset identical to the one Phase 3 uses', function (): void {
    $dataset = SeedData::load(DemoPartnerSeeder::DATASET);

    expect($dataset['_meta']['demo'] ?? null)->toBeTrue()
        ->and($dataset['_meta']['fictional'] ?? null)->toBeTrue()
        ->and(SeedData::list($dataset['items']))->toHaveCount(10);
});
