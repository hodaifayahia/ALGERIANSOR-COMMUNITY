<?php

use App\Models\Certificate;
use App\Models\TalentProfile;
use App\Models\User;
use App\Settings\FeatureSettings;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DemoCertificateSeeder;
use Database\Seeders\DemoEventSeeder;
use Database\Seeders\DemoTalentSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\DemoVolunteeringSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\seed;

/*
 * Demo talents and certificates (Phase 8 contract §12, §13 p8-talents): Arabic, deterministic, idempotent, no
 * notifications.
 */

it('seeds the demo talents and certificates once', function (): void {
    Notification::fake();
    $features = app(FeatureSettings::class);
    $features->events = true;
    $features->initiatives = true;
    $features->save();

    seed([RolesAndPermissionsSeeder::class, FacultySeeder::class, CauseSeeder::class, DemoUserSeeder::class, DemoEventSeeder::class, DemoVolunteeringSeeder::class]);
    seed([DemoTalentSeeder::class, DemoCertificateSeeder::class]);

    $profiles = TalentProfile::withoutGlobalScopes()->count();
    $certificates = Certificate::withoutGlobalScopes()->count();

    seed([DemoTalentSeeder::class, DemoCertificateSeeder::class]);

    $student = User::withoutGlobalScopes()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->sole();
    $main = TalentProfile::withoutGlobalScopes()->where('user_id', $student->getKey())->sole();
    $manual = Certificate::withoutGlobalScopes()->where('type', 'manual')->sole();

    expect($profiles)->toBe(count(DemoTalentSeeder::OTHER_PROFILES) + 1)
        ->and(TalentProfile::withoutGlobalScopes()->count())->toBe($profiles)
        ->and(Certificate::withoutGlobalScopes()->count())->toBe($certificates)
        ->and($main->headline)->toBe(DemoTalentSeeder::MAIN_HEADLINE)
        ->and($main->isPublic())->toBeTrue()
        ->and(TalentProfile::withoutGlobalScopes()->whereNotNull('hidden_at')->count())->toBe(1)
        ->and($manual->getTranslation('title', 'ar'))->toBe(DemoCertificateSeeder::MANUAL_TITLE)
        ->and(Certificate::withoutGlobalScopes()->whereNotNull('revoked_at')->count())->toBe(1)
        ->and(Certificate::withoutGlobalScopes()->where('type', 'event_attendance')->exists())->toBeTrue()
        ->and(Certificate::withoutGlobalScopes()->where('type', 'volunteer_hours')->whereNotNull('hours')->exists())->toBeTrue();

    Notification::assertNothingSent();
});
