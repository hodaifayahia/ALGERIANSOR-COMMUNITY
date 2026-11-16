<?php

use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageBrandingSettings;
use App\Models\User;
use App\Support\Brand\Oklch;
use App\Support\Brand\Palette;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Facade;
use Livewire\Livewire;

/*
 * Cross-module: the brand colours an administrator saves on the branding settings page (B5) become the
 * CSS colour variables of every panel (B1, AppliesAsrBranding + BrandColors) and of the public site's root
 * view (B2 + B1).
 */

it('turns the brand colours saved by an administrator into the colour variables of the panels and the public site', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $student = createUser(Role::Student);
    $defaultPrimary = Oklch::fromHex(Palette::anchor('primary'))->toCss();
    $defaultAccent = Oklch::fromHex(Palette::anchor('accent'))->toCss();

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee("--primary-600:{$defaultPrimary};", false);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('--color-primary-600:', false);

    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageBrandingSettings::class)
        ->fillForm(['primary_color' => '#5B2A86', 'accent_color' => '#E0A526'])
        ->call('save')
        ->assertHasNoFormErrors();

    $primary = Oklch::fromHex('#5B2A86')->toCss();
    $accent = Oklch::fromHex('#E0A526')->toCss();

    // In production every request starts with fresh scoped services (a new PHP-FPM process, or Octane's flush),
    // so Filament boots the panel and builds its colour registry again. Test requests share one application:
    // start a new request lifecycle the same way.
    app()->forgetScopedInstances();
    Facade::clearResolvedInstances();

    // Panels: primary and the accent-fed warning colour are pinned to the chosen hex at their anchor steps.
    foreach (['admin' => $admin, 'student' => $student] as $panel => $member) {
        $this->actingAs($member)
            ->get("/{$panel}")
            ->assertOk()
            ->assertSee("--primary-600:{$primary};", false)
            ->assertSee("--accent-500:{$accent};", false)
            ->assertSee("--warning-500:{$accent};", false)
            ->assertDontSee("--primary-600:{$defaultPrimary};", false)
            ->assertDontSee("--accent-500:{$defaultAccent};", false);
    }

    // Public site: the root view redefines the Tailwind tokens of the changed scales only.
    $this->get('/')
        ->assertOk()
        ->assertSee('--color-primary-600: #5B2A86;', false)
        ->assertSee('--color-accent-500: #E0A526;', false)
        ->assertDontSee('--color-secondary-700:', false);
});
