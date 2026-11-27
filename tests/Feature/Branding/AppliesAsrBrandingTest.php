<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\AvatarProviders\IllustratedAvatarProvider;
use App\Filament\Concerns\AppliesAsrBranding;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Brand\BrandColors;
use App\Support\Brand\IllustratedAvatars;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;

/*
 * App\Filament\Concerns\AppliesAsrBranding: the shared visual identity of the admin, teacher and student panels.
 */

dataset('panel ids', ['admin', 'teacher', 'student']);

dataset('panel members', [
    'admin' => [fn (array $attributes = []): User => User::factory()->admin()->withTwoFactor()->create($attributes), 'admin'],
    'teacher' => [fn (array $attributes = []): User => createUser(Role::Teacher, $attributes), 'teacher'],
    'student' => [fn (array $attributes = []): User => createUser(Role::Student, $attributes), 'student'],
]);

it('configures the brand, colours, theme, fonts, dark mode, avatars and layout of every panel', function (string $id): void {
    $panel = Filament::getPanel($id);

    expect($panel?->getBrandName())->toBe('ASR')
        ->and($panel?->getBrandLogoHeight())->toBe('2.5rem')
        ->and($panel?->getFavicon())->toBe(asset('favicon.svg'))
        ->and($panel?->getColors())->toBe(BrandColors::forFilament())
        ->and($panel?->getViteTheme())->toBe('resources/css/filament/theme.css')
        ->and($panel?->getFontFamily())->toBe('Inter Variable')
        ->and($panel?->getFontProvider())->toBe(LocalFontProvider::class)
        ->and($panel?->getFontHtml()->toHtml())->toBe('')
        ->and($panel?->getFontPreload())->toBe([])
        ->and($panel?->hasDarkMode())->toBeTrue()
        ->and($panel?->isDarkModeForced())->toBeFalse()
        ->and($panel?->getDefaultThemeMode())->toBe(ThemeMode::System)
        ->and($panel?->getDefaultAvatarProvider())->toBe(IllustratedAvatarProvider::class)
        ->and($panel?->isSidebarCollapsibleOnDesktop())->toBeTrue()
        ->and($panel?->getMaxContentWidth())->toBe(Width::ScreenTwoExtraLarge);
})->with('panel ids');

it('keeps a content width that the panel provider chose before applying the brand', function (): void {
    $provider = new class
    {
        use AppliesAsrBranding;

        public function brand(Panel $panel): Panel
        {
            return $this->applyAsrBranding($panel);
        }
    };

    $panel = $provider->brand(Panel::make()->id('narrow')->maxContentWidth(Width::FiveExtraLarge));

    expect($panel->getMaxContentWidth())->toBe(Width::FiveExtraLarge);
});

it('renders the brand name, logo, icons and partnership credit on panel pages', function (Closure $makeMember, string $panel): void {
    $this->actingAs($makeMember())
        ->get("/{$panel}")
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'ASR', '</title>'], false)
        ->assertSee(asset('images/brand/logo.webp'), false)
        ->assertSee(asset('images/brand/logo.png'), false)
        ->assertSee('alt="'.__('branding.logo.alt', [], 'ar').'"', false)
        ->assertSee('asr-logo-plate', false)
        ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="32x32" />', false)
        ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" />', false)
        ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'" />', false)
        ->assertSee(__('branding.credit.university', [], 'ar'))
        ->assertSee(__('branding.credit.spoken', [], 'ar'));
})->with('panel members');

it('sets the page language and direction from the member language', function (Closure $makeMember, string $panel, Locale $locale): void {
    $response = $this->actingAs($makeMember(['locale' => $locale]))->get("/{$panel}");

    $response->assertOk();
    expect($response->getContent())->toMatch('/<html\s+lang="'.$locale->value.'"\s+dir="'.$locale->direction().'"/');
})->with('panel members')->with([
    'Arabic' => [Locale::Ar],
    'French' => [Locale::Fr],
    'English' => [Locale::En],
]);

it('offers every language in the user menu, written in itself, with the current one checked', function (Closure $makeMember, string $panel, Locale $current): void {
    $expected = [__('branding.locale_switcher.label', [], $current->value)];

    foreach (Locale::cases() as $locale) {
        $expected[] = route('locale.switch', ['locale' => $locale->value]);
        $expected[] = 'aria-checked="'.($locale === $current ? 'true' : 'false').'"';
        $expected[] = 'lang="'.$locale->value.'"';
        $expected[] = $locale->nativeName();
    }

    $this->actingAs($makeMember(['locale' => $current]))
        ->get("/{$panel}")
        ->assertOk()
        ->assertSeeInOrder($expected, false);
})->with('panel members')->with([
    'Arabic' => [Locale::Ar],
    'French' => [Locale::Fr],
]);

it('loads no font, avatar or script from a third-party host', function (Closure $makeMember, string $panel): void {
    $member = $makeMember();

    $this->actingAs($member)
        ->get("/{$panel}")
        ->assertOk()
        ->assertSee(IllustratedAvatars::urlFor($member), false)
        ->assertDontSee('fonts.bunny.net', false)
        ->assertDontSee('fonts.googleapis.com', false)
        ->assertDontSee('fonts.gstatic.com', false)
        ->assertDontSee('ui-avatars.com', false);
})->with('panel members');

it('uses the logos and favicon uploaded in the general settings', function (): void {
    $settings = app(GeneralSettings::class);
    $settings->logo_light_path = 'branding/logo-light.png';
    $settings->logo_dark_path = 'branding/logo-dark.png';
    $settings->favicon_path = 'branding/favicon.png';
    $settings->save();

    $this->actingAs(createUser(Role::Student))
        ->get('/student')
        ->assertOk()
        ->assertSee('src="'.Storage::disk('public')->url('branding/logo-light.png').'"', false)
        ->assertSee('src="'.Storage::disk('public')->url('branding/logo-dark.png').'"', false)
        ->assertSee('<link rel="icon" href="'.Storage::disk('public')->url('branding/favicon.png').'" />', false)
        ->assertDontSee('asr-logo-plate', false)
        ->assertDontSee(asset('favicon.ico'), false)
        ->assertDontSee(asset('images/brand/logo.png'), false);
});
