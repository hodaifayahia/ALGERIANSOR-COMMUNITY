<?php

use App\Models\Project;
use App\Models\User;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DemoProjectSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\seed;

/*
 * DemoProjectSeeder (Phase 7 contract §12): eight Arabic projects covering every status, idempotent, no notifications.
 */

it('seeds the demo projects once and without notifications', function (): void {
    Notification::fake();

    seed([RolesAndPermissionsSeeder::class, FacultySeeder::class, CauseSeeder::class, DemoUserSeeder::class, DemoProjectSeeder::class]);
    seed(DemoProjectSeeder::class);

    $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->firstOrFail();
    $projects = Project::withoutGlobalScopes()->get();

    expect($projects)->toHaveCount(8)
        ->and($projects->pluck('status')->unique())->toHaveCount(8)
        ->and($projects->where('is_public', true))->toHaveCount(3)
        ->and($projects->firstWhere('lead_id', $student->id)?->reviews()->count())->toBe(2)
        ->and($projects->filter(fn (Project $project): bool => $project->votingIsOpen()))->toHaveCount(1)
        ->and($projects->filter(fn (Project $project): bool => $project->votingHasClosed() && $project->votes()->exists()))->toHaveCount(1);

    Notification::assertNothingSent();
});
