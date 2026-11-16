<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Admin\Pages\Dashboard as AdminDashboard;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Navigation\NavigationGroup;
use App\Filament\Partner\Pages\Dashboard as PartnerDashboard;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Shared\Pages\Privacy;
use App\Filament\Shared\Pages\Security;
use App\Filament\Student\Pages\Dashboard as StudentDashboard;
use App\Filament\Teacher\Pages\Dashboard as TeacherDashboard;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\ResolveCurrentInstitution;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Pages\Dashboard as FilamentDashboard;
use Livewire\Livewire;

/*
 * Core wiring of the four panels (App\Filament\Concerns\ConfiguresAsrPanel) and the page stubs.
 */

dataset('panel ids', ['admin', 'teacher', 'student', 'partner']);

dataset('panel members', [
    'admin' => [fn (): User => User::factory()->admin()->withTwoFactor()->create(), 'admin'],
    'teacher' => [fn (): User => createUser(Role::Teacher), 'teacher'],
    'student' => [fn (): User => createUser(Role::Student), 'student'],
    'partner' => [fn (): User => createUser(Role::Partner), 'partner'],
]);

it('registers the admin, teacher, student and partner panels at their own path with admin as the default', function (string $id): void {
    $panel = Filament::getPanel($id);

    expect($panel?->getPath())->toBe($id)
        ->and(Filament::getDefaultPanel()->getId())->toBe('admin');
})->with('panel ids');

it('has no Filament sign-in, registration, password reset or email verification pages', function (string $id): void {
    $panel = Filament::getPanel($id);

    expect($panel?->hasLogin())->toBeFalse()
        ->and($panel?->hasRegistration())->toBeFalse()
        ->and($panel?->hasPasswordReset())->toBeFalse()
        ->and($panel?->hasEmailVerification())->toBeFalse();
})->with('panel ids');

it('uses the shared profile page, database notifications, global search shortcuts and theme', function (string $id): void {
    $panel = Filament::getPanel($id);

    expect($panel?->getProfilePage())->toBe(EditProfile::class)
        ->and($panel?->isProfilePageSimple())->toBeFalse()
        ->and($panel?->hasEmailChangeVerification())->toBeTrue()
        ->and($panel?->hasDatabaseNotifications())->toBeTrue()
        ->and($panel?->getDatabaseNotificationsPollingInterval())->toBe('30s')
        ->and($panel?->getGlobalSearchKeyBindings())->toBe(['command+k', 'ctrl+k'])
        ->and($panel?->getViteTheme())->toBe('resources/css/filament/theme.css');
})->with('panel ids');

it('discovers the panel dashboard and the shared pages', function (string $id, string $dashboard): void {
    $pages = Filament::getPanel($id)?->getPages() ?? [];

    expect($pages)->toContain($dashboard, Security::class, Privacy::class, Onboarding::class)
        ->not->toContain(FilamentDashboard::class, EditProfile::class);
})->with([
    'admin' => ['admin', AdminDashboard::class],
    'teacher' => ['teacher', TeacherDashboard::class],
    'student' => ['student', StudentDashboard::class],
    'partner' => ['partner', PartnerDashboard::class],
]);

it('chains the access check, authentication, the institution view and the panel specific checks', function (string $id, array $panelChecks): void {
    expect(Filament::getPanel($id)?->getAuthMiddleware())
        ->toBe([EnsureUserCanAccessPanel::class, Authenticate::class, ResolveCurrentInstitution::class, ...$panelChecks]);
})->with([
    'admin' => ['admin', [EnsureTwoFactorIsConfigured::class]],
    'teacher' => ['teacher', [EnsureOnboardingIsComplete::class]],
    'student' => ['student', [EnsureOnboardingIsComplete::class]],
    'partner (no onboarding, optional two-factor authentication)' => ['partner', []],
]);

it('applies the panel access checks to Livewire requests as well', function (): void {
    expect(Livewire::getPersistentMiddleware())->toContain(
        EnsureUserCanAccessPanel::class,
        Authenticate::class,
        ResolveCurrentInstitution::class,
        EnsureTwoFactorIsConfigured::class,
        EnsureOnboardingIsComplete::class,
    );
});
it('orders the admin navigation groups like the enum and translates them per request', function (): void {
    $groups = Filament::getPanel('admin')?->getNavigationGroups() ?? [];

    expect(array_keys($groups))->toBe(array_map(fn (NavigationGroup $group): string => $group->name, NavigationGroup::cases()));

    app()->setLocale('fr');
    expect($groups['Members']->getLabel())->toBe('Membres');

    app()->setLocale('ar');
    expect($groups['Members']->getLabel())->toBe('الأعضاء');
});

it('files the role editor of Filament Shield under the members group', function (): void {
    Filament::setCurrentPanel('admin');

    expect(Filament::getPanel('admin')?->getResources())->toContain(RoleResource::class)
        ->and(RoleResource::getNavigationGroup())->toBe(NavigationGroup::Members);
});

it('shows the members group in the admin navigation in the member language', function (Locale $locale, string $label): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => $locale]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee($label)
        ->assertSee(route('filament.admin.resources.shield.roles.index'), false);
})->with([
    'Arabic' => [Locale::Ar, 'الأعضاء'],
    'French' => [Locale::Fr, 'Membres'],
    'English' => [Locale::En, 'Members'],
]);

it('links the profile, security and privacy pages from the user menu', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())
        ->get("/{$panel}")
        ->assertOk()
        ->assertSee(route("filament.{$panel}.auth.profile"), false)
        ->assertSee(route("filament.{$panel}.pages.security"), false)
        ->assertSee(route("filament.{$panel}.pages.privacy"), false)
        ->assertSee(__('navigation.pages.security', [], 'ar'))
        ->assertSee(__('navigation.pages.privacy', [], 'ar'));
})->with('panel members');

it('renders the dashboard of each panel with its translated title', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())
        ->get("/{$panel}")
        ->assertOk()
        ->assertSee(__("navigation.pages.{$panel}_dashboard", [], 'ar'));
})->with('panel members');

it('renders the shared account pages in every panel', function (Closure $makeMember, string $panel, string $page, string $titleKey): void {
    $this->actingAs($makeMember())
        ->get("/{$panel}/{$page}")
        ->assertOk()
        ->assertSee(__($titleKey, [], 'ar'));
})->with('panel members')->with([
    'profile' => ['profile', 'navigation.pages.profile'],
    'security' => ['security', 'account.security.two_factor.heading'],
    'privacy' => ['privacy', 'privacy.heading'],
]);

it('renders the onboarding page in the teacher and student panels', function (string $panel): void {
    $member = User::factory()->{$panel}()->notOnboarded()->create();

    $this->actingAs($member)
        ->get("/{$panel}/onboarding")
        ->assertOk()
        ->assertSee(__('onboarding.welcome.heading', [], 'ar'));
})->with(['teacher', 'student']);

it('lets members correct their names on the shared profile page', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['name_ar' => 'أمينة بن عيسى', 'name' => 'Amina Benaissa'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->refresh())
        ->name_ar->toBe('أمينة بن عيسى')
        ->name->toBe('Amina Benaissa');
});
