<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Providers\SettingsServiceProvider;
use App\Support\Institutions\CurrentInstitution;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Audit entries are tagged with an institution by a fixed rule (contract D10, App\Models\Activity): the subject's
 * institution, the institution itself, null for every platform-level subject whatever the actor's view, and for
 * subject-less entries the institution of a member-mode actor only.
 */

beforeEach(function (): void {
    $this->other = createInstitution();
});

it('tags an entry with the institution of an institution-scoped subject', function (): void {
    $faculty = Faculty::factory()->forInstitution($this->other)->create();
    $student = createUser(Role::Student, ['institution_id' => $this->other->id]);

    expect(Activity::query()->forSubject($faculty)->where('event', 'created')->sole()->institution_id)->toBe($this->other->id)
        ->and(Activity::query()->forSubject($student)->where('event', 'created')->sole()->institution_id)->toBe($this->other->id);
});

it('leaves entries about shared causes and institution-less users untagged', function (): void {
    $cause = Cause::factory()->create();
    $partner = createUser(Role::Partner);

    expect(Activity::query()->forSubject($cause)->where('event', 'created')->sole()->institution_id)->toBeNull()
        ->and(Activity::query()->forSubject($partner)->where('event', 'created')->sole()->institution_id)->toBeNull();
});

it('tags an entry about an institution with the institution itself', function (): void {
    expect(Activity::query()->forSubject($this->other)->where('event', 'created')->sole()->institution_id)->toBe($this->other->id);
});

it('leaves the entry about a deleted institution untagged instead of pointing at the deleted row', function (): void {
    $this->actingAs(createUser(Role::Admin));
    $institutionId = $this->other->id;
    $morphClass = $this->other->getMorphClass();

    $this->other->delete();

    $deleted = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $morphClass)
        ->where('subject_id', $institutionId)
        ->where('event', 'deleted')
        ->sole();

    $unloaded = Activity::query()->create([
        'log_name' => 'default',
        'description' => 'imported',
        'event' => 'imported',
        'subject_type' => $morphClass,
        'subject_id' => $institutionId,
    ]);

    expect($deleted->institution_id)->toBeNull()
        ->and($unloaded->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->forSubject($this->other)->where('event', 'created')->sole()->institution_id)->toBeNull();
});

it('never tags platform-level subjects, even when a national admin is switched to an institution', function (): void {
    $this->actingAs(createUser(Role::Admin));
    CurrentInstitution::instance()->viewAs($this->other->id);

    $organization = Organization::factory()->create();
    $application = PartnerApplication::factory()->create();
    $role = RoleModel::findByName(Role::Teacher->value);
    $settingsEntry = activity(SettingsServiceProvider::ACTIVITY_LOG)->event('updated')->log('updated');
    $roleEntry = activity()->performedOn($role)->event('permissions_attached')->log('permissions_attached');
    $subjectless = activity()->event('custom')->log('custom');

    expect(Activity::query()->withoutGlobalScopes()->forSubject($organization)->sole()->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->forSubject($application)->sole()->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->findOrFail($roleEntry?->id)->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->findOrFail($settingsEntry?->id)->institution_id)->toBeNull()
        ->and(Activity::query()->withoutGlobalScopes()->findOrFail($subjectless?->id)->institution_id)->toBeNull();
});

it('tags subject-less entries with the institution of a member-mode actor only', function (): void {
    $this->actingAs(createUser(Role::InstitutionAdmin));

    $memberEntry = activity()->event('custom')->log('custom');
    $settingsEntry = activity(SettingsServiceProvider::ACTIVITY_LOG)->event('updated')->log('updated');

    $this->actingAs(createUser(Role::Partner));
    $closedEntry = activity()->event('custom')->log('custom');

    $this->actingAs(createUser(Role::Admin));
    $nationalEntry = activity()->event('custom')->log('custom');

    $entries = Activity::query()->withoutGlobalScopes()->whereKey([$memberEntry?->id, $settingsEntry?->id, $closedEntry?->id, $nationalEntry?->id])->pluck('institution_id', 'id');

    expect($entries[$memberEntry?->id])->toBe(primaryInstitution()->id)
        ->and($entries[$settingsEntry?->id])->toBeNull()
        ->and($entries[$closedEntry?->id])->toBeNull()
        ->and($entries[$nationalEntry?->id])->toBeNull();
});

it('resolves the institution of a subject that is not loaded', function (): void {
    $faculty = Faculty::factory()->forInstitution($this->other)->create();

    $entry = Activity::query()->create([
        'log_name' => 'default',
        'description' => 'imported',
        'event' => 'imported',
        'subject_type' => $faculty->getMorphClass(),
        'subject_id' => $faculty->id,
    ]);

    expect($entry->institution_id)->toBe($this->other->id);
});
