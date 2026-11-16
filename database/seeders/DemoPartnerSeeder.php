<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnershipInterest;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Database\Seeders\Support\SeedData;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Demo partner organisations (local, testing and demo environments only), one per item of the fictional showcase
 * dataset database/data/showcase/partners.json (shared with Phase 3): names, short names and descriptions from the
 * dataset, no website, e-mail, phone or logo (the dataset has none), and **never public** (`is_public` false: the
 * public site shows demo partners only as badged showcase content, never as live data).
 *
 * Also seeds the partner account partner@example.com (owner of the first organisation, password "password") and
 * five clearly fictional applications (example.com contacts, names marked demo): three pending, one approved
 * (linked to the second organisation) and one rejected with a reason. Skips when partner@example.com exists.
 */
class DemoPartnerSeeder extends Seeder
{
    public const string DATASET = 'showcase/partners.json';

    public const string PARTNER_EMAIL = 'partner@example.com';

    public const int FAKER_SEED = 20261118;

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoPartnerSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        // E-mail addresses are unique platform-wide: look the account up without the institution scope.
        if (User::withoutInstitutionScope()->withTrashed()->where('email', self::PARTNER_EMAIL)->exists()) {
            $this->command?->info('Demo partners already exist: skipping DemoPartnerSeeder.');

            return;
        }

        $items = SeedData::list(SeedData::load(self::DATASET)['items'] ?? null);

        if (count($items) < 2) {
            throw new RuntimeException('database/data/showcase/partners.json must list at least two organisations.');
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            // Partners are platform-level (no institution): write unrestricted.
            CurrentInstitution::instance()->runUnrestricted(function () use ($items): void {
                DB::transaction(fn () => $this->seed($items));
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        $this->command?->info(sprintf('Seeded %d demo partner organisations.', count($items)));
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function seed(array $items): void
    {
        $organizations = [];

        foreach ($items as $position => $item) {
            $organization = new Organization;
            SeedData::fillTranslations($organization, 'name', SeedData::translations($item['name'] ?? null));
            SeedData::fillTranslations($organization, 'short_name', SeedData::translations($item['short_name'] ?? null));
            SeedData::fillTranslations($organization, 'description', SeedData::translations($item['description'] ?? null));

            $organization->fill([
                'type' => OrganizationType::fromShowcase((string) ($item['type'] ?? 'other')),
                'tier' => isset($item['tier']) ? PartnerTier::fromShowcase((string) $item['tier']) : null,
                'is_active' => true,
                'is_public' => false,
                'sort_order' => $position + 1,
                'partnership_started_at' => now()->subDays((int) ($item['since_days_ago'] ?? 0))->toDateString(),
            ]);

            if (is_string($item['slug'] ?? null) && $item['slug'] !== '') {
                $organization->slug = $item['slug'];
            }

            $organization->save();
            $organizations[] = $organization;
        }

        $partner = User::factory()->partner($organizations[0])->create([
            'name' => 'Demo Partner',
            'name_ar' => 'شريك تجريبي',
            'email' => self::PARTNER_EMAIL,
            'password' => Hash::make(DemoUserSeeder::PASSWORD),
        ]);

        $this->seedApplications($organizations[1]);

        $partner->unsetRelation('organizations');
    }

    protected function seedApplications(Organization $approvedOrganization): void
    {
        $arabic = FakerFactory::create('ar_DZ');
        $french = FakerFactory::create('fr_FR');
        $arabic->seed(self::FAKER_SEED);
        $french->seed(self::FAKER_SEED);

        $reviewer = User::withoutInstitutionScope()->role(Role::Admin->value)->orderBy('id')->first();

        $applications = [
            ['status' => PartnerApplicationStatus::Pending, 'type' => OrganizationType::Company, 'locale' => 'ar', 'days' => 2],
            ['status' => PartnerApplicationStatus::Pending, 'type' => OrganizationType::Association, 'locale' => 'fr', 'days' => 6],
            ['status' => PartnerApplicationStatus::Pending, 'type' => OrganizationType::Startup, 'locale' => 'en', 'days' => 11],
            ['status' => PartnerApplicationStatus::Approved, 'type' => $approvedOrganization->type, 'locale' => 'ar', 'days' => 40],
            ['status' => PartnerApplicationStatus::Rejected, 'type' => OrganizationType::Other, 'locale' => 'fr', 'days' => 25],
        ];

        foreach ($applications as $index => $spec) {
            $number = $index + 1;
            $createdAt = now()->subDays($spec['days']);
            $contactName = $french->firstName().' '.$french->lastName();

            $application = new PartnerApplication;
            $application->forceFill([
                'status' => $spec['status'],
                'organization_name' => match ($spec['locale']) {
                    'ar' => 'جهة تجريبية '.$number.' (تجريبي)',
                    'fr' => 'Organisation fictive '.$number.' (démo)',
                    default => 'Fictional organisation '.$number.' (demo)',
                },
                'organization_type' => $spec['type'],
                'contact_name' => $contactName,
                'contact_name_ar' => $arabic->firstName().' '.$arabic->lastName(),
                'contact_role' => null,
                'contact_email' => 'demo.applicant'.$number.'@example.com',
                'interests' => [PartnershipInterest::HostVolunteers, PartnershipInterest::Expertise],
                'message' => null,
                'locale' => $spec['locale'],
                'privacy_consent_at' => $createdAt,
                'terms_accepted_at' => $createdAt,
                'consent_version' => (string) config('asr.privacy.consent_version'),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($spec['status'] === PartnerApplicationStatus::Approved) {
                // The approval created the partner account; its invitation has not been accepted yet
                // (unverified, never signed in, unusable random password).
                $owner = User::factory()->partner($approvedOrganization)->unverified()->create([
                    'name' => $contactName,
                    'name_ar' => (string) $application->contact_name_ar,
                    'email' => $application->contact_email,
                    'password' => Str::password(32),
                    'locale' => $spec['locale'],
                ]);

                $application->forceFill([
                    'organization_name' => Str::limit((string) $approvedOrganization->getTranslation('name', 'fr', false), 190, '').' (démo)',
                    'reviewed_by' => $reviewer?->getKey(),
                    'reviewed_at' => $createdAt->copy()->addDays(3),
                    'organization_id' => $approvedOrganization->getKey(),
                    'user_id' => $owner->getKey(),
                ]);
            }

            if ($spec['status'] === PartnerApplicationStatus::Rejected) {
                $application->forceFill([
                    'reviewed_by' => $reviewer?->getKey(),
                    'reviewed_at' => $createdAt->copy()->addDays(2),
                    'decision_note' => 'Demande de démonstration : le domaine d’activité ne correspond pas aux activités actuelles du programme.',
                ]);
            }

            $application->save();
        }
    }
}
