<?php

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use App\Notifications\Announcements\AnnouncementPublished;
use App\Support\Announcements\AnnouncementTargeting;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DemoAnnouncementSeeder;
use Database\Seeders\DemoCommunitySeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\InstitutionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

/*
 * Arabic demo announcements (Phases 5-6 contract §12): national urgent with acknowledgements, faculty, space,
 * scheduled and expired; seeded once, without notifications.
 */

it('seeds the demo announcements once and without notifications', function (): void {
    Notification::fake();

    $this->seed([
        RolesAndPermissionsSeeder::class,
        InstitutionSeeder::class,
        FacultySeeder::class,
        CauseSeeder::class,
        DemoUserSeeder::class,
        DemoCommunitySeeder::class,
        DemoAnnouncementSeeder::class,
    ]);

    $announcements = Announcement::withoutGlobalScopes()->get()->keyBy('title');
    $national = $announcements->get(DemoAnnouncementSeeder::MARKER_TITLE);
    $student = User::withoutGlobalScopes()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->sole();

    expect($announcements)->toHaveCount(5)
        ->and($national->institution_id)->toBeNull()
        ->and($national->priority)->toBe(AnnouncementPriority::Urgent)
        ->and($national->requires_acknowledgement)->toBeTrue()
        ->and($announcements->where('audience', AnnouncementAudience::Space))->toHaveCount(1)
        ->and($announcements->where('audience', AnnouncementAudience::Faculty))->toHaveCount(1)
        ->and($announcements->filter(fn (Announcement $announcement): bool => $announcement->publish_at?->isFuture() === true))->toHaveCount(1)
        ->and($announcements->filter(fn (Announcement $announcement): bool => ! $announcement->isActive() && $announcement->publish_at?->isPast() === true))->toHaveCount(1)
        ->and(AnnouncementRead::query()->where('announcement_id', $national->id)->whereNotNull('acknowledged_at')->count())->toBe(5)
        ->and(app(AnnouncementTargeting::class)->visibleTo($student)->count())->toBe(3);

    $this->seed(DemoAnnouncementSeeder::class);

    expect(Announcement::withoutGlobalScopes()->count())->toBe(5);
    Notification::assertNotSentTo($student, AnnouncementPublished::class);
});
