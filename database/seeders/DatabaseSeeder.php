<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Model events stay enabled while seeding: slugs (spatie/laravel-sluggable) are generated in
 * `creating` listeners. The seeders switch the activity log off themselves and run unrestricted
 * (CurrentInstitution::runUnrestricted()).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            InstitutionSeeder::class,
            FacultySeeder::class,
            CauseSeeder::class,
            // Default badge catalogue (Phase 8, ADR P8-I), in every environment.
            BadgeSeeder::class,
        ]);

        if (app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->call([
                DemoUserSeeder::class,
                DemoInstitutionSeeder::class,
                DemoPartnerSeeder::class,
                DemoCommunitySeeder::class,
                DemoMessagingSeeder::class,
                DemoAnnouncementSeeder::class,
                DemoEventSeeder::class,
                DemoVolunteeringSeeder::class,
                DemoProjectSeeder::class,
                DemoIncubatorSeeder::class,
                DemoTalentSeeder::class,
                DemoAgreementSeeder::class,
                DemoNewsSeeder::class,
                DemoRecognitionSeeder::class,
                DemoCertificateSeeder::class,
            ]);
        }

        // Fixed QA accounts (docs/qa/ACCOUNTS.md), in the qa environment only.
        $this->call(QaAccountsSeeder::class);

        // Public site rows (Phase 3), in every environment; showcase data is read at runtime, never seeded.
        $this->call(PublicSiteSeeder::class);
    }
}
