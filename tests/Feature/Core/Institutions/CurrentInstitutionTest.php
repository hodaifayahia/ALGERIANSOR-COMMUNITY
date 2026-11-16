<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Models\Faculty;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Session\Session;
use Illuminate\Log\Context\Repository as ContextRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Facade;
use Livewire\Livewire;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

/*
 * CurrentInstitution (ADR-041, contract §4.1, D2, D18): the four modes, their resolution order, the temporary
 * overrides, the events that reset the state and the hidden Context round trip used by queued jobs.
 */

function institutionView(): CurrentInstitution
{
    return CurrentInstitution::instance();
}

function sessionStore(): Session
{
    return app('session.store');
}

it('is unrestricted for guests and console code', function (): void {
    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted)
        ->and(institutionView()->id())->toBeNull()
        ->and(institutionView()->get())->toBeNull()
        ->and(institutionView()->isRestricted())->toBeFalse()
        ->and(institutionView()->fencesWrites())->toBeFalse()
        ->and(institutionView()->idForWrites())->toBeNull();
});

it('restricts a member to their own institution', function (Role $role): void {
    $member = createUser($role);
    $this->actingAs($member);

    expect(institutionView()->mode())->toBe(InstitutionMode::Member)
        ->and(institutionView()->id())->toBe(primaryInstitution()->id)
        ->and(institutionView()->get()?->is(primaryInstitution()))->toBeTrue()
        ->and(institutionView()->isRestricted())->toBeTrue()
        ->and(institutionView()->isNationalView())->toBeFalse()
        ->and(institutionView()->fencesWrites())->toBeTrue()
        ->and(institutionView()->idForWrites())->toBe(primaryInstitution()->id);
})->with([
    'student' => [Role::Student],
    'teacher' => [Role::Teacher],
    'institution admin' => [Role::InstitutionAdmin],
    'media cell' => [Role::MediaCell],
]);

it('restricts the administrator of another institution to it', function (): void {
    $institution = createInstitution();
    $this->actingAs(createUser(Role::InstitutionAdmin, ['institution_id' => $institution->id]));

    expect(institutionView()->mode())->toBe(InstitutionMode::Member)
        ->and(institutionView()->id())->toBe($institution->id);
});

it('lets a national admin view every institution until they choose one', function (): void {
    $admin = createUser(Role::Admin);
    $institution = createInstitution();

    institutionView()->resolveFor($admin, sessionStore());
    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted);

    sessionStore()->put(CurrentInstitution::SESSION_KEY, CurrentInstitution::ALL);
    institutionView()->resolveFor($admin, sessionStore());
    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted)
        ->and(institutionView()->canSwitch($admin))->toBeTrue();

    sessionStore()->put(CurrentInstitution::SESSION_KEY, $institution->id);
    institutionView()->resolveFor($admin, sessionStore());
    expect(institutionView()->mode())->toBe(InstitutionMode::National)
        ->and(institutionView()->id())->toBe($institution->id)
        ->and(institutionView()->isNationalView())->toBeTrue()
        ->and(institutionView()->isRestricted())->toBeTrue()
        ->and(institutionView()->fencesWrites())->toBeFalse()
        ->and(institutionView()->idForWrites())->toBe($institution->id)
        ->and(institutionView()->get()?->is($institution))->toBeTrue();
});

it('forgets an unknown institution chosen by a national admin', function (): void {
    $admin = createUser(Role::Admin);
    sessionStore()->put(CurrentInstitution::SESSION_KEY, 999_999);

    institutionView()->resolveFor($admin, sessionStore());

    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted)
        ->and(sessionStore()->has(CurrentInstitution::SESSION_KEY))->toBeFalse();
});

it('ignores the session choice of anyone who is not national', function (): void {
    $administrator = createUser(Role::InstitutionAdmin);
    $other = createInstitution();
    sessionStore()->put(CurrentInstitution::SESSION_KEY, $other->id);

    institutionView()->resolveFor($administrator, sessionStore());

    expect(institutionView()->mode())->toBe(InstitutionMode::Member)
        ->and(institutionView()->id())->toBe(primaryInstitution()->id)
        ->and(institutionView()->canSwitch($administrator))->toBeFalse();
});

it('fails closed for members without an institution', function (Closure $makeMember): void {
    $this->actingAs($makeMember());

    expect(institutionView()->mode())->toBe(InstitutionMode::Closed)
        ->and(institutionView()->id())->toBeNull()
        ->and(institutionView()->isRestricted())->toBeTrue()
        ->and(institutionView()->fencesWrites())->toBeTrue();
})->with([
    'partner' => [fn (): User => createUser(Role::Partner)],
    'student without institution' => [fn (): User => User::factory()->student()->national()->create()],
    'institution admin without institution' => [fn (): User => User::factory()->institutionAdmin()->national()->create()],
]);

it('restores the previous state after runFor and runUnrestricted, even on failure', function (): void {
    $other = createInstitution();
    $this->actingAs(createUser(Role::Student));

    $inside = institutionView()->runFor($other, function () use ($other): array {
        $nested = institutionView()->runUnrestricted(fn (): InstitutionMode => institutionView()->mode());

        return [institutionView()->mode(), institutionView()->id(), $nested, institutionView()->id() === $other->id];
    });

    expect($inside)->toBe([InstitutionMode::Member, $other->id, InstitutionMode::Unrestricted, true])
        ->and(institutionView()->mode())->toBe(InstitutionMode::Member)
        ->and(institutionView()->id())->toBe(primaryInstitution()->id);

    expect(fn () => institutionView()->runUnrestricted(fn () => throw new RuntimeException('boom')))
        ->toThrow(RuntimeException::class);

    expect(institutionView()->id())->toBe(primaryInstitution()->id)
        ->and(Context::getHidden(CurrentInstitution::CONTEXT_KEY))->toBe(['mode' => 'member', 'id' => primaryInstitution()->id]);
});

it('forgets the state after sign-in, sign-out and impersonation events', function (Closure $event): void {
    $member = createUser(Role::Student);
    $other = createInstitution();
    institutionView()->viewAs($other->id);

    expect(institutionView()->mode())->toBe(InstitutionMode::National);

    event($event($member));

    expect(Context::hasHidden(CurrentInstitution::CONTEXT_KEY))->toBeFalse()
        ->and(institutionView()->mode())->toBe(InstitutionMode::Unrestricted);
})->with([
    'login' => [fn (User $user): object => new Login('web', $user, false)],
    'logout' => [fn (User $user): object => new Logout('web', $user)],
    'enter impersonation' => [fn (User $user): object => new EnterImpersonation(createUser(Role::Admin), $user)],
    'leave impersonation' => [fn (User $user): object => new LeaveImpersonation(createUser(Role::Admin), $user)],
]);

it('resolves the state again when a test signs in another member', function (): void {
    $other = createInstitution();
    $ownStudent = createUser(Role::Student);
    $foreignStudent = createUser(Role::Student, ['institution_id' => $other->id]);
    $admin = createUser(Role::Admin);

    $this->actingAs($ownStudent);
    expect(institutionView()->id())->toBe(primaryInstitution()->id);

    $this->actingAs($foreignStudent);
    expect(institutionView()->id())->toBe($other->id);

    $this->actingAs($admin);
    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted);
});

it('resolves the state lazily from the signed-in member inside Livewire tests', function (): void {
    $other = createInstitution();
    $own = Faculty::factory()->create();
    $foreign = Faculty::factory()->forInstitution($other)->create();

    Filament::setCurrentPanel('admin');
    $this->actingAs(createUser(Role::InstitutionAdmin));

    Livewire::test(ListFaculties::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$foreign]);

    expect(institutionView()->mode())->toBe(InstitutionMode::Member);
});

it('travels with queued jobs through hidden Context', function (): void {
    $other = createInstitution();
    $this->actingAs(createUser(Role::Student, ['institution_id' => $other->id]));

    expect(institutionView()->id())->toBe($other->id);

    $payload = app(ContextRepository::class)->dehydrate();

    // A fresh worker state: scoped instances, facades and guards are reset before each job.
    app()->forgetScopedInstances();
    Facade::clearResolvedInstances();
    Auth::forgetGuards();

    expect(institutionView()->mode())->toBe(InstitutionMode::Unrestricted);

    app(ContextRepository::class)->hydrate($payload);

    expect(institutionView()->mode())->toBe(InstitutionMode::Member)
        ->and(institutionView()->id())->toBe($other->id);
});

it('mirrors every state change into hidden Context', function (): void {
    $other = createInstitution();

    institutionView()->restrictTo($other->id);
    expect(Context::getHidden(CurrentInstitution::CONTEXT_KEY))->toBe(['mode' => 'member', 'id' => $other->id]);

    institutionView()->viewAs($other->id);
    expect(Context::getHidden(CurrentInstitution::CONTEXT_KEY))->toBe(['mode' => 'national', 'id' => $other->id]);

    institutionView()->restrictTo(null);
    expect(Context::getHidden(CurrentInstitution::CONTEXT_KEY))->toBe(['mode' => 'closed', 'id' => null]);

    institutionView()->unrestricted();
    expect(Context::getHidden(CurrentInstitution::CONTEXT_KEY))->toBe(['mode' => 'unrestricted', 'id' => null]);

    institutionView()->forget();
    expect(Context::hasHidden(CurrentInstitution::CONTEXT_KEY))->toBeFalse();
});
