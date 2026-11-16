<?php

use App\Enums\Role;
use App\Models\PartnerApplication;

/*
 * PartnerApplicationPolicy (contract §5.2): applications come from the public form only; national administrators
 * review them; only pending, non-deleted applications can be edited, approved or rejected.
 */

it('lets national administrators review applications and decide on pending ones only', function (): void {
    $admin = createUser(Role::Admin);
    $pending = PartnerApplication::factory()->create();
    $approved = PartnerApplication::factory()->approved()->create();
    $rejected = PartnerApplication::factory()->rejected()->create();
    $withdrawn = tap(PartnerApplication::factory()->create())->delete();

    expect($admin->can('viewAny', PartnerApplication::class))->toBeTrue()
        ->and($admin->can('view', $approved))->toBeTrue()
        ->and($admin->can('update', $pending))->toBeTrue()
        ->and($admin->can('update', $approved))->toBeFalse()
        ->and($admin->can('update', $withdrawn))->toBeFalse()
        ->and($admin->can('approve', $pending))->toBeTrue()
        ->and($admin->can('reject', $pending))->toBeTrue()
        ->and($admin->can('approve', $approved))->toBeFalse()
        ->and($admin->can('reject', $rejected))->toBeFalse()
        ->and($admin->can('approve', $withdrawn))->toBeFalse()
        ->and($admin->can('delete', $pending))->toBeTrue()
        ->and($admin->can('restore', $withdrawn))->toBeTrue()
        ->and($admin->can('forceDelete', $withdrawn))->toBeTrue();
});

it('never creates applications from the panel and never acts in bulk', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('create', PartnerApplication::class))->toBeFalse()
        ->and($admin->can('deleteAny', PartnerApplication::class))->toBeFalse()
        ->and($admin->can('restoreAny', PartnerApplication::class))->toBeFalse()
        ->and($admin->can('forceDeleteAny', PartnerApplication::class))->toBeFalse();
});

it('keeps applications away from institution administrators, partners and members', function (Role $role): void {
    $member = createUser($role);
    $pending = PartnerApplication::factory()->create();

    expect($member->can('viewAny', PartnerApplication::class))->toBeFalse()
        ->and($member->can('view', $pending))->toBeFalse()
        ->and($member->can('update', $pending))->toBeFalse()
        ->and($member->can('approve', $pending))->toBeFalse()
        ->and($member->can('reject', $pending))->toBeFalse()
        ->and($member->can('delete', $pending))->toBeFalse();
})->with([Role::InstitutionAdmin, Role::Partner, Role::Teacher, Role::Student, Role::MediaCell]);

it('builds a signed withdrawal link and routes notifications to the applicant', function (): void {
    $application = PartnerApplication::factory()->create(['contact_email' => 'applicant@example.com', 'locale' => 'fr']);

    expect($application->withdrawalUrl())->toContain('/partners/applications/'.$application->uuid.'/withdraw')
        ->toContain('signature=')
        ->toContain('expires=')
        ->and($application->routeNotificationForMail())->toBe('applicant@example.com')
        ->and($application->preferredLocale())->toBe('fr')
        ->and($application->isPending())->toBeTrue()
        ->and(PartnerApplication::query()->pending()->count())->toBe(1);
});
