<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\SetLocale;
use App\Models\Organization;
use App\Models\User;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * HTTP access matrix of /admin, /teacher and /student: EnsureUserCanAccessPanel (redirects and
 * sign-outs) in front of Filament's Authenticate. The two-factor and onboarding checks have their own files.
 */

dataset('panels', ['admin', 'teacher', 'student', 'partner']);

/**
 * Fortify registers `verification.notice` once email verification is enabled (B2); until then the
 * test registers a stand-in so the expected redirect target is the same.
 */
function accessMatrixEnsureVerificationNoticeRoute(): void
{
    if (Route::has('verification.notice')) {
        return;
    }

    Route::get('/email/verify', fn (): string => 'verify')->middleware('web')->name('verification.notice');
    Route::getRoutes()->refreshNameLookups();
}

it('opens the panels of the member role and sends the others to the home panel', function (Closure $makeMember, array $openPanels, string $homePanel, string $panel): void {
    $response = $this->actingAs($makeMember())->get("/{$panel}");

    if (in_array($panel, $openPanels, true)) {
        $response->assertOk();
    } else {
        $response->assertRedirect("/{$homePanel}");
    }
})->with([
    'admin' => [fn (): User => User::factory()->admin()->withTwoFactor()->create(), ['admin'], 'admin'],
    'institution admin' => [fn (): User => User::factory()->institutionAdmin()->withTwoFactor()->create(), ['admin'], 'admin'],
    'partner' => [fn (): User => createUser(Role::Partner), ['partner'], 'partner'],
    'alumni' => [fn (): User => User::factory()->alumni()->create(), ['student'], 'student'],
    'teacher' => [fn (): User => createUser(Role::Teacher), ['teacher'], 'teacher'],
    'student' => [fn (): User => createUser(Role::Student), ['student'], 'student'],
    'staff' => [fn (): User => createStaff(), ['student'], 'student'],
    'student in the media cell' => [fn (): User => createUser(Role::MediaCell), ['admin', 'student'], 'student'],
])->with('panels');

it('sends verified accounts awaiting approval to the pending page', function (string $panel): void {
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)->get("/{$panel}")->assertRedirect(route('account.pending'));
})->with('panels');

it('sends unverified accounts to the verification notice', function (string $panel): void {
    accessMatrixEnsureVerificationNoticeRoute();
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)->get("/{$panel}")->assertRedirect(route('verification.notice'));
})->with('panels');

it('signs blocked accounts out and sends them to the login page with the reason', function (Closure $makeMember, string $messageKey, string $panel): void {
    $member = $makeMember();

    $this->actingAs($member)
        ->withHeader('Accept-Language', 'fr')
        ->get("/{$panel}")
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __($messageKey, [], 'ar'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'ar');

    $this->assertGuest();
})->with([
    'suspended' => [fn (): User => User::factory()->suspended()->student()->create(), 'asr.access.suspended'],
    'rejected' => [fn (): User => User::factory()->rejected()->teacher()->create(), 'asr.access.rejected'],
    'soft-deleted' => [fn (): User => tap(createUser(Role::Teacher))->delete(), 'asr.access.unavailable'],
])->with('panels');

it('signs out a session whose account was deleted after signing in', function (string $panel): void {
    $student = createUser(Role::Student);
    $student->delete();
    $sessionKey = Auth::guard('web')->getName();

    $this->withSession([$sessionKey => $student->getKey()])
        ->withHeader('Accept-Language', 'ar')
        ->get("/{$panel}")
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('asr.access.unavailable', [], 'ar'))
        ->assertSessionMissing($sessionKey);
})->with('panels');

it('shows the login page in the language of the sign-out reason', function (Locale $locale, string $browserLanguage): void {
    $member = User::factory()->suspended()->student()->create(['locale' => $locale]);
    $reason = __('asr.access.suspended', [], $locale->value);

    $this->actingAs($member)
        ->withHeader('Accept-Language', $browserLanguage)
        ->get('/student')
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', $reason)
        ->assertSessionHas(SetLocale::SESSION_KEY, $locale->value);

    $this->withHeader('Accept-Language', $browserLanguage)
        ->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.locale', $locale->value)
            ->where('app.direction', $locale->direction())
            ->where('flash.error', $reason));
})->with([
    'French member on an Arabic browser' => [Locale::Fr, 'ar'],
    'Arabic member on a French browser' => [Locale::Ar, 'fr'],
]);

it('keeps the visitor language when it signs out a deleted account', function (): void {
    $student = createUser(Role::Student);
    $student->delete();

    $this->withSession([Auth::guard('web')->getName() => $student->getKey(), SetLocale::SESSION_KEY => 'fr'])
        ->withHeader('Accept-Language', 'ar')
        ->get('/student')
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('asr.access.unavailable', [], 'fr'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'fr');
});

it('sends guests to the login page', function (string $panel): void {
    $this->get("/{$panel}")->assertRedirect(route('login'));
})->with('panels');

it('tells a member sent back to their own panel why', function (): void {
    $student = createUser(Role::Student);

    $this->actingAs($student)
        ->withHeader('Sec-Fetch-Dest', 'document')
        ->followingRedirects()
        ->get('/teacher')
        ->assertOk()
        ->assertSee(__('asr.access.wrong_panel', [], 'ar'));
});

it('sends members without a role to the home page', function (string $panel): void {
    $this->actingAs(User::factory()->create())->get("/{$panel}")->assertRedirect(url('/'));
})->with('panels');

it('forbids the home panel of a member it refuses instead of redirecting in a loop', function (): void {
    RoleModel::findByName(Role::MediaCell->value)->revokePermissionTo('Access:AdminPanel');
    $member = tap(User::factory()->create())->assignRole(Role::MediaCell->value);

    $this->actingAs($member)->get('/admin')->assertForbidden();
});

it('forbids the partner panel to a partner whose organisation is inactive instead of redirecting in a loop', function (Closure $breakOrganization): void {
    $organization = Organization::factory()->create();
    $partner = User::factory()->partner($organization)->create();
    $breakOrganization($organization);

    $this->actingAs($partner)->get('/partner')->assertForbidden();
})->with([
    'inactive' => [fn (Organization $organization) => $organization->update(['is_active' => false])],
    'deleted' => [fn (Organization $organization) => $organization->delete()],
]);

it('keeps partners out of the other panels', function (string $panel): void {
    $this->actingAs(createUser(Role::Partner))->get("/{$panel}")->assertRedirect('/partner');
})->with(['admin', 'teacher', 'student']);

it('sends media cell members requesting a participant or partner panel to their home panel', function (Closure $makeMember, string $homePanel, string $panel): void {
    $response = $this->actingAs($makeMember())->get("/{$panel}");

    if ($panel === $homePanel) {
        $response->assertOk();
    } else {
        $response->assertRedirect("/{$homePanel}");
    }
})->with([
    'media cell only' => [fn (): User => tap(User::factory()->create())->assignRole(Role::MediaCell->value), 'admin'],
    'student in the media cell (demo)' => [fn (): User => User::factory()->student()->mediaCell()->create(), 'student'],
])->with(['teacher', 'student', 'partner']);

it('runs the access check before Filament authentication', function (string $panel): void {
    $route = Route::getRoutes()->getByName("filament.{$panel}.pages.dashboard");
    expect($route)->not->toBeNull();

    $middleware = app('router')->gatherRouteMiddleware($route);

    expect($middleware)->toContain(EnsureUserCanAccessPanel::class, Authenticate::class)
        ->and(array_search(EnsureUserCanAccessPanel::class, $middleware, true))
        ->toBeLessThan(array_search(Authenticate::class, $middleware, true));
})->with('panels');
