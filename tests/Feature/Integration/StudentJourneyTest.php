<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Student\Pages\Dashboard as StudentDashboard;
use App\Models\Cause;
use App\Models\Department;
use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\Feature\Integration\Support\Journey;

/*
 * Cross-module journey of a student: public registration (B2) → e-mail verification (Fortify) → sign-in
 * (B2) → panel access checks (Core) → onboarding wizard (B3) → "My hub" (B3).
 */

it('takes a student from the registration form to their hub', function (): void {
    Notification::fake();
    Sleep::fake();
    $department = Department::factory()->create();
    $cause = Cause::factory()->create();

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('register.store'), Journey::registration($department, ['causes' => [$cause->id]]))
        ->assertRedirect(route('verification.notice'));

    $student = User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->sole();

    $this->assertAuthenticatedAs($student);
    expect($student->status)->toBe(AccountStatus::Active)
        ->and($student->primaryRole())->toBe(Role::Student)
        ->and($student->hasVerifiedEmail())->toBeFalse();

    // Until the address is verified, the panel sends the member back to the verification notice.
    $this->get('/student')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/VerifyEmail')
            ->where('email', $student->email));

    // The link of the verification e-mail opens the student panel.
    $verificationUrl = null;
    Notification::assertSentTo($student, QueuedVerifyEmail::class, function (QueuedVerifyEmail $notification) use ($student, &$verificationUrl): bool {
        $verificationUrl = $notification->toMail($student)->actionUrl;

        return true;
    });

    expect($verificationUrl)->toBeString();
    $this->get((string) $verificationUrl)->assertRedirect(url('/student'));
    expect($student->refresh()->hasVerifiedEmail())->toBeTrue();

    // Signing out, then in again with the password chosen at registration, lands on the student panel.
    $this->post(route('logout'));
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => 'amina.benaissa@univ-ghardaia.dz', 'password' => Journey::PASSWORD])
        ->assertRedirect(url('/student'));
    $this->assertAuthenticatedAs($student);

    // The first visit opens the onboarding wizard, which leads to the hub.
    $this->get('/student')->assertRedirect(Onboarding::getUrl(panel: 'student'));

    Filament::setCurrentPanel('student');
    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish')
        ->assertHasNoFormErrors()
        ->assertRedirect(StudentDashboard::getUrl(panel: 'student'));

    expect($student->refresh()->onboarded_at)->not->toBeNull()
        ->and($student->causes()->pluck('causes.id')->all())->toBe([$cause->id]);

    $this->get('/student')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSeeText('أمينة بن عيسى')
        ->assertSeeText($cause->short_name ?? $cause->name);
});
