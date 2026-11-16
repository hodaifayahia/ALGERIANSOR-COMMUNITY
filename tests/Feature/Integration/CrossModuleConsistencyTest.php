<?php

use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Models\Department;
use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Actions\ForceDeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Integration\Support\Journey;

/*
 * Contracts between modules built separately: Shield's role editor and config/asr-permissions.php (Core/B4/B5),
 * settings changes in the admin activity log (B5 → B4), permanent deletion and the privacy purge (B4 → B3),
 * and one phone number format for registration, the profile page and the admin user form (B2/B3/B4).
 */

it('offers in the role editor exactly the permissions of config/asr-permissions.php', function (): void {
    Filament::setCurrentPanel('admin');

    expect(FilamentShield::getEntitiesPermissions())->toEqualCanonicalizing(config('asr-permissions.permissions'));
});

it('shows settings changes in the activity log under their settings group and field labels', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['registration_open' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::query()->where('log_name', 'settings')->sole();

    expect(ActivityPresenter::subjectSummary($activity))->toBe(__('navigation.groups.settings').' · '.__('settings.groups.registration'))
        ->and(ActivityPresenter::changedAttributeLabels($activity))->toBe([__('settings.registration.fields.registration_open.label')])
        ->and(ActivityPresenter::changes($activity))->toBe([[
            'attribute' => 'registration_open',
            'label' => __('settings.registration.fields.registration_open.label'),
            'old' => [['text' => __('admin.common.yes'), 'locale' => null, 'swatch' => null]],
            'new' => [['text' => __('admin.common.no'), 'locale' => null, 'swatch' => null]],
        ]]);

    Livewire::test(ListActivities::class)
        ->assertCanSeeTableRecords([$activity])
        ->assertTableColumnStateSet('subject_type', __('navigation.groups.settings'), record: $activity)
        ->assertTableColumnStateSet('causer_name', $admin->display_name, record: $activity);
});

it('erases the member data with the privacy purge when an administrator deletes an account for good', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $student = createUser(Role::Student);
    $student->update(['name_ar' => 'اسم معدَّل']);
    $student->delete();

    $aboutStudent = fn () => Activity::query()->where('subject_type', $student->getMorphClass())->where('subject_id', $student->id);
    expect($aboutStudent()->exists())->toBeTrue();

    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
        ->callAction(ForceDeleteAction::class)
        ->assertHasNoErrors();

    $this->assertModelMissing($student);
    expect($aboutStudent()->exists())->toBeFalse();
});

it('keeps a phone number accepted at registration valid on the profile page and in the admin user form', function (): void {
    Notification::fake();
    Sleep::fake();
    $department = Department::factory()->create();

    $this->post(route('register.store'), Journey::registration($department, ['phone' => '+213 (0)661 23-45-67']))
        ->assertSessionHasNoErrors();

    $student = User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->sole();
    $student->forceFill(['email_verified_at' => now(), 'onboarded_at' => now()])->save();

    expect($student->profile?->phone)->toBe('0661234567');

    // The member saves the profile page without touching the number…
    $this->actingAs($student->refresh());
    Filament::setCurrentPanel('student');
    Livewire::test(EditProfile::class)->call('save')->assertHasNoFormErrors();

    // …and so does an administrator in the users resource, where a spaced number is normalised the same way.
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');
    Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])->call('save')->assertHasNoFormErrors();
    Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
        ->fillForm(['profile.phone' => '0771 23 45 67'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->profile->refresh()->phone)->toBe('0771234567');
});

it('refuses the same phone numbers at registration, on the profile page and in the admin user form', function (string $phone): void {
    Sleep::fake();
    $department = Department::factory()->create();
    $student = createUser(Role::Student, [], ['phone' => '0661234567']);

    $this->post(route('register.store'), Journey::registration($department, ['phone' => $phone]))
        ->assertSessionHasErrors('phone');

    $this->actingAs($student);
    Filament::setCurrentPanel('student');
    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => $phone])
        ->call('save')
        ->assertHasFormErrors(['phone']);

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');
    Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
        ->fillForm(['profile.phone' => $phone])
        ->call('save')
        ->assertHasFormErrors(['profile.phone']);

    expect($student->profile?->refresh()->phone)->toBe('0661234567');
})->with([
    'landline' => ['029 88 12 34'],
    'unknown prefix' => ['0861234567'],
    'foreign number' => ['+33 6 12 34 56 78'],
]);
