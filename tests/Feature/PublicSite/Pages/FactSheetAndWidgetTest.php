<?php

use App\Enums\Role;
use App\Filament\Admin\Widgets\ContentToFillWidget;
use App\Models\User;
use App\Settings\CompanyProfileSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * The printable fact sheet (ADR P3-J), the dashboard's content-to-fill widget and the retirement of the homepage
 * settings page (ADR P3-F).
 */

beforeEach(function (): void {
    PagesFixtures::seedSite();
});

it('renders the fact sheet in each locale, noindex, from the company profile', function (string $route, string $locale): void {
    $this->get(route($route))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn ($page) => $page
            ->component('public/FactSheet')
            ->where('seo.robots', 'noindex,nofollow')
            ->has('sheet.programme')
            ->has('sheet.metrics')
            ->where('sheet.urls.home', route($locale === 'ar' ? 'home' : "{$locale}.home"))
            ->where('sheet.university.logo', null));
})->with([
    'ar' => ['media-kit.fact-sheet', 'ar'],
    'fr' => ['fr.media-kit.fact-sheet', 'fr'],
]);

it('never publishes a placeholder on the fact sheet in production', function (): void {
    PagesFixtures::production();

    $settings = app(CompanyProfileSettings::class);
    $settings->company_founding_year = 2020;
    $settings->save();

    $response = $this->get(route('en.media-kit.fact-sheet'))->assertOk();

    expect($response->getContent())->not->toContain('[TO FILL')
        ->and($response->viewData('page')['props']['sheet']['company']['founding_year'])->toBe(2020)
        ->and($response->viewData('page')['props']['sheet']['company']['legal_form'])->toBeNull();
});

it('shows the content-to-fill widget to the profile editors only, with the published issues', function (): void {
    Filament::setCurrentPanel('admin');

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    expect(ContentToFillWidget::canView())->toBeTrue();

    $counts = ContentToFillWidget::counts();

    expect($counts['placeholders'])->toBeGreaterThan(0)
        ->and($counts['missing'])->toBeGreaterThan(0);

    Livewire::test(ContentToFillWidget::class)
        ->assertOk()
        ->assertSee(__('pages.widget.placeholders'));

    $this->actingAs(createUser(Role::MediaCell));
    expect(ContentToFillWidget::canView())->toBeTrue();

    foreach ([Role::InstitutionAdmin, Role::Teacher] as $role) {
        $this->actingAs(createUser($role));
        expect(ContentToFillWidget::canView())->toBeFalse();
    }
});

it('retired the homepage settings page', function (): void {
    expect(file_exists(app_path('Filament/Admin/Pages/Settings/ManageHomepageSettings.php')))->toBeFalse()
        ->and(file_exists(base_path('tests/Feature/Settings/ManageHomepageSettingsTest.php')))->toBeFalse();

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $this->get('/admin/settings/homepage')->assertNotFound();
});
