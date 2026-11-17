<?php

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DemoEventSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

use function Pest\Laravel\seed;

/*
 * DemoEventSeeder (Phases 5-6 contract §12): four Arabic events, student@'s ticket, the waiting list and the past
 * check-ins; idempotent.
 */

it('seeds the demo events once', function (): void {
    seed([RolesAndPermissionsSeeder::class, FacultySeeder::class, CauseSeeder::class, DemoUserSeeder::class, DemoEventSeeder::class]);
    seed(DemoEventSeeder::class);

    $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->firstOrFail();
    $events = Event::withoutGlobalScopes()->get();

    expect($events)->toHaveCount(4)
        ->and($events->where('is_public', true))->toHaveCount(2)
        ->and(EventRegistration::query()->where('user_id', $student->id)->where('status', RegistrationStatus::Registered)->count())->toBe(2)
        ->and(EventRegistration::query()->where('status', RegistrationStatus::Waitlisted)->count())->toBe(2)
        ->and(EventRegistration::query()->whereNotNull('checked_in_at')->count())->toBe(4);
});
