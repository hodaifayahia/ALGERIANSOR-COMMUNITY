<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageBrandingSettings;
use App\Filament\Admin\Pages\Settings\ManageFeatureSettings;
use App\Filament\Admin\Pages\Settings\ManageGeneralSettings;
use App\Filament\Admin\Pages\Settings\ManageHomepageSettings;
use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;

/*
 * Access to the admin settings pages: each page opens with its Shield page permission (View:Manage…Settings).
 */

dataset('settings pages', [
    'general' => [ManageGeneralSettings::class, '/admin/settings/general', 'general', 'View:ManageGeneralSettings'],
    'branding' => [ManageBrandingSettings::class, '/admin/settings/branding', 'branding', 'View:ManageBrandingSettings'],
    'homepage' => [ManageHomepageSettings::class, '/admin/settings/homepage', 'homepage', 'View:ManageHomepageSettings'],
    'registration' => [ManageRegistrationSettings::class, '/admin/settings/registration', 'registration', 'View:ManageRegistrationSettings'],
    'features' => [ManageFeatureSettings::class, '/admin/settings/features', 'features', 'View:ManageFeatureSettings'],
]);

it('renders every settings page for administrators', function (string $page, string $path, string $key): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)
        ->get($path)
        ->assertOk()
        ->assertSee(__("settings.pages.{$key}.title", [], 'ar'))
        ->assertSee(__("settings.pages.{$key}.subheading", [], 'ar'));
})->with('settings pages');

it('renders the settings pages in the language of the administrator', function (Locale $locale, string $path, string $title): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => $locale]);

    $response = $this->actingAs($admin)->get($path);

    $response->assertOk()->assertSee($title);
    expect(preg_match('/<html\s[^>]*lang="'.$locale->value.'"[^>]*dir="ltr"/', (string) $response->getContent()))->toBe(1);
})->with([
    'French branding' => [Locale::Fr, '/admin/settings/branding', 'Identité visuelle'],
    'English branding' => [Locale::En, '/admin/settings/branding', 'Visual identity'],
    'French registration' => [Locale::Fr, '/admin/settings/registration', 'Paramètres d’inscription'],
    'English modules' => [Locale::En, '/admin/settings/features', 'Platform modules'],
]);

it('forbids every settings page to admin panel members without its permission', function (string $page, string $path): void {
    $member = createUser(Role::MediaCell);

    $this->actingAs($member)->get($path)->assertForbidden();
})->with('settings pages');

it('opens a settings page to a member holding only that page permission', function (): void {
    $member = createUser(Role::MediaCell);
    $member->givePermissionTo('View:ManageHomepageSettings');

    $this->actingAs($member)->get('/admin/settings/homepage')->assertOk();
    $this->actingAs($member)->get('/admin/settings/general')->assertForbidden();
});

it('sends teachers and students back to their own panel', function (Closure $makeMember, string $home): void {
    $this->actingAs($makeMember())
        ->get('/admin/settings/general')
        ->assertRedirect($home);
})->with([
    'teacher' => [fn (): User => createUser(Role::Teacher), '/teacher'],
    'student' => [fn (): User => createUser(Role::Student), '/student'],
]);

it('sends guests to the sign-in page', function (): void {
    $this->get('/admin/settings/general')->assertRedirect(route('login'));
});

it('lists the settings pages in order under the settings group for administrators', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)
        ->get('/admin/settings/features')
        ->assertOk()
        ->assertSeeInOrder([
            __('navigation.groups.settings', [], 'ar'),
            url('/admin/settings/general'),
            url('/admin/settings/branding'),
            url('/admin/settings/homepage'),
            url('/admin/settings/registration'),
            url('/admin/settings/features'),
        ], false);
});

it('lists only the settings pages that the member may open', function (): void {
    $member = createUser(Role::MediaCell);
    $member->givePermissionTo('View:ManageHomepageSettings');

    $this->actingAs($member)
        ->get('/admin/settings/homepage')
        ->assertOk()
        ->assertSee(url('/admin/settings/homepage'), false)
        ->assertDontSee(url('/admin/settings/general'), false)
        ->assertDontSee(url('/admin/settings/branding'), false)
        ->assertDontSee(url('/admin/settings/registration'), false)
        ->assertDontSee(url('/admin/settings/features'), false);
});

it('checks the page permission that Filament Shield generates and the seeder creates', function (string $page, string $path, string $key, string $permission): void {
    expect(array_keys(FilamentShield::getPages()[$page]['permissions'] ?? []))->toBe([$permission])
        ->and($page::permissionName())->toBe($permission)
        ->and(config('asr-permissions.permissions'))->toContain($permission);
})->with('settings pages');
