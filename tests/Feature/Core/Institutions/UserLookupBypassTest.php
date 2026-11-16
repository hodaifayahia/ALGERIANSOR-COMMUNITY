<?php

use App\Enums\Role;
use App\Filament\Exports\UserExporter;
use App\Models\Activity;
use App\Models\Export;
use App\Models\User;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Exports\Models\Export as BaseExport;
use Illuminate\Support\Facades\Auth;

/*
 * User look-ups that serve authentication or show an actor bypass the institution scope (contract D19): the
 * asr-eloquent user provider, Filament's Export::user, and the actor relations (approver, graduatedBy, causer).
 */

beforeEach(function (): void {
    $this->other = createInstitution();
    $this->nationalAdmin = createUser(Role::Admin);
    $this->foreignStudent = createUser(Role::Student, ['institution_id' => $this->other->id]);
});

it('authenticates users of every institution and national admins while restricted to one', function (): void {
    $this->actingAs(createUser(Role::Student));
    $provider = Auth::createUserProvider('users');

    expect(config('auth.providers.users.driver'))->toBe('asr-eloquent')
        ->and(CurrentInstitution::instance()->isRestricted())->toBeTrue()
        ->and(User::query()->whereKey($this->nationalAdmin->id)->exists())->toBeFalse()
        ->and($provider?->retrieveById($this->nationalAdmin->id)?->getAuthIdentifier())->toBe($this->nationalAdmin->id)
        ->and($provider?->retrieveById($this->foreignStudent->id)?->getAuthIdentifier())->toBe($this->foreignStudent->id)
        ->and($provider?->retrieveByCredentials(['email' => $this->foreignStudent->email])?->getAuthIdentifier())->toBe($this->foreignStudent->id);
});

it('binds the application export model so the export\'s user resolves in every institution mode', function (): void {
    expect(app(BaseExport::class))->toBeInstanceOf(Export::class);

    $export = new Export;
    $export->forceFill([
        'file_disk' => 'local',
        'file_name' => 'members',
        'exporter' => UserExporter::class,
        'total_rows' => 0,
        'user_id' => $this->nationalAdmin->id,
    ])->save();

    $this->actingAs($this->nationalAdmin);
    CurrentInstitution::instance()->viewAs($this->other->id);

    expect(User::query()->whereKey($this->nationalAdmin->id)->exists())->toBeFalse()
        ->and(Export::query()->findOrFail($export->id)->user?->is($this->nationalAdmin))->toBeTrue();
});

it('shows the actors of audit entries, approvals and graduations across institutions', function (): void {
    $student = createUser(Role::Student);
    $student->forceFill(['approved_by' => $this->nationalAdmin->id, 'approved_at' => now()])->save();
    $student->profile?->forceFill(['graduated_by' => $this->nationalAdmin->id])->save();

    activity()->performedOn($student)->causedBy($this->nationalAdmin)->event('updated')->log('updated');

    $this->actingAs(createUser(Role::InstitutionAdmin));

    $entry = Activity::query()->with('causer')->forSubject($student)->where('event', 'updated')->sole();
    $reloaded = User::query()->with(['approver', 'profile.graduatedBy'])->findOrFail($student->id);

    expect($entry->causer?->is($this->nationalAdmin))->toBeTrue()
        ->and($reloaded->approver?->is($this->nationalAdmin))->toBeTrue()
        ->and($reloaded->profile?->graduatedBy?->is($this->nationalAdmin))->toBeTrue()
        ->and(UserProfile::query()->whereKey($student->profile?->id)->exists())->toBeTrue();
});
