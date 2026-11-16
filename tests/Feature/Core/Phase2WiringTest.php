<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Filament\Navigation\NavigationGroup;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

/*
 * Phase 2 wiring that every track builds on (contract §5.4, §10.2): routes, the public partner page and its props,
 * the admin resources of the new models and the partner panel. Behaviour owned by a track is tested by that track.
 */

it('registers the Phase 2 routes', function (string $name, string $method, string $uri): void {
    $route = Route::getRoutes()->getByName($name);

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe($uri)
        ->and($route?->methods())->toContain($method);
})->with([
    ['partners.apply.create', 'GET', 'partners/apply'],
    ['partners.apply.store', 'POST', 'partners/apply'],
    ['partners.withdraw.show', 'GET', 'partners/applications/{application}/withdraw'],
    ['partners.withdraw.store', 'POST', 'partners/applications/{application}/withdraw'],
    ['invitation.accept', 'GET', 'invitation/{user}'],
    ['institution.switch', 'POST', 'institution/switch'],
]);

it('protects the signed, throttled and guest-only routes', function (): void {
    $middleware = fn (string $name): array => Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [];

    expect($middleware('partners.apply.store'))->toContain('throttle:partner-application')
        ->and($middleware('partners.withdraw.show'))->toContain('signed', 'throttle:6,1')
        ->and($middleware('partners.withdraw.store'))->toContain('signed', 'throttle:6,1')
        ->and($middleware('invitation.accept'))->toContain('signed', 'guest', 'throttle:6,1')
        ->and($middleware('institution.switch'))->toContain('auth');
});

it('renders the public partner page with its props', function (): void {
    $this->get(route('partners.apply.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('partners/Apply')
            ->has('applicationsOpen')
            ->has('organizationTypes', 10)
            ->has('interests', 6)
            ->where('consentVersion', config('asr.privacy.consent_version'))
            ->where('rejectedRetentionDays', (int) config('asr.partners.rejected_retention_days')));
});

it('gives the privacy page the partner retention periods', function (): void {
    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('legal/Privacy')
            ->where('consentVersion', '2026-11.2')
            ->where('partnerRejectedRetentionDays', 180)
            ->where('partnerPendingRetentionDays', 365)
            ->where('partnerApprovedContactRetentionDays', 180));
});

it('files the new admin resources under their navigation groups with translated labels', function (string $resource, NavigationGroup $group, string $key): void {
    app()->setLocale('ar');

    expect($resource::getNavigationGroup())->toBe($group)
        ->and($resource::getModelLabel())->toBe(__("models.{$key}.singular"))
        ->and($resource::getPluralModelLabel())->toBe(__("models.{$key}.plural"));
})->with([
    [InstitutionResource::class, NavigationGroup::Members, 'institution'],
    [OrganizationResource::class, NavigationGroup::Partnerships, 'organization'],
    [PartnerApplicationResource::class, NavigationGroup::Partnerships, 'partner_application'],
]);

it('opens the lists of the new admin resources to national administrators only', function (string $resource): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $teacher = createUser(Role::Teacher);

    $this->actingAs($admin)->get($resource::getUrl('index', panel: 'admin'))->assertOk();
    $this->actingAs($teacher)->get($resource::getUrl('index', panel: 'admin'))->assertRedirect('/teacher');
})->with([InstitutionResource::class, OrganizationResource::class, PartnerApplicationResource::class]);

it('renders the partner dashboard for a partner', function (): void {
    $this->actingAs(createUser(Role::Partner))
        ->get('/partner')
        ->assertOk()
        ->assertSee(__('navigation.pages.partner_dashboard', [], 'ar'));
});
