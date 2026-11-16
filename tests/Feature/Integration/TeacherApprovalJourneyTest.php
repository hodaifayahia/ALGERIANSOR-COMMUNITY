<?php

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\ViewUser;
use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Teacher\Pages\Dashboard as TeacherDashboard;
use App\Models\Cause;
use App\Models\Department;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use Filament\Facades\Filament;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Integration\Support\Journey;

/*
 * Cross-module journey of a teacher: registration (B2) → pending account page (Core/B2) → the administrator
 * is notified in the admin panel (B2 → B4) and approves the account from the users resource (B4) → the
 * teacher is notified (B4), finishes the onboarding (B3) and reaches the teacher workspace (B3).
 * Notifications are delivered for real (sync queue) so the database channel is exercised end to end.
 */

it('takes a teacher from registration through approval to the teacher workspace', function (): void {
    Sleep::fake();
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => Locale::Ar]);
    $department = Department::factory()->create();
    $cause = Cause::factory()->create();

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('register.store'), Journey::registration($department, [
            'name_ar' => 'يوسف باحمد',
            'name' => 'Youcef Bahmed',
            'email' => 'youcef.bahmed@univ-ghardaia.dz',
            'member_type' => 'teacher',
            'employee_id' => 'ENS-00412',
        ]))
        ->assertRedirect(route('verification.notice'));

    $teacher = User::query()->where('email', 'youcef.bahmed@univ-ghardaia.dz')->sole();

    expect($teacher->status)->toBe(AccountStatus::Pending)
        ->and($teacher->primaryRole())->toBe(Role::Teacher);

    // The administrator finds the request in the notification bell, linked to the member page of the users resource.
    $request = $admin->notifications()->where('type', NewTeacherAwaitingApproval::class)->sole();

    expect(collect(data_get($request->data, 'actions'))->pluck('url')->all())
        ->toContain(route('filament.admin.resources.users.view', ['record' => $teacher]));

    // Once the address is verified, the teacher waits on the pending page and cannot open the panel yet.
    $this->get(Journey::verificationUrl($teacher))->assertRedirect(route('account.pending'));

    $this->get(route('account.pending'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('account/Pending')
            ->where('account.status', AccountStatus::Pending->value)
            ->where('account.email_verified', true));

    $this->get('/teacher')->assertRedirect(route('account.pending'));

    // The administrator approves the account from the member page.
    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ViewUser::class, ['record' => $teacher->getRouteKey()])
        ->assertActionVisible('approve')
        ->callAction('approve')
        ->assertHasNoErrors()
        ->assertNotified(__('admin.users.actions.approve.success'));

    expect($teacher->refresh())
        ->status->toBe(AccountStatus::Active)
        ->approved_by->toBe($admin->id)
        ->and($teacher->notifications()->where('type', TeacherAccountApproved::class)->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'approved')->where('subject_id', $teacher->id)->exists())->toBeTrue();

    // The teacher is now let in: onboarding first, then the workspace.
    $this->actingAs($teacher);

    $this->get(route('account.pending'))->assertRedirect(url('/teacher'));
    $this->get('/teacher')->assertRedirect(Onboarding::getUrl(panel: 'teacher'));

    Filament::setCurrentPanel('teacher');
    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish')
        ->assertHasNoFormErrors()
        ->assertRedirect(TeacherDashboard::getUrl(panel: 'teacher'));

    $this->get('/teacher')
        ->assertOk()
        ->assertSeeText('يوسف باحمد');

    // The student panel stays closed to the teacher.
    $this->get('/student')->assertRedirect(url('/teacher'));
});
