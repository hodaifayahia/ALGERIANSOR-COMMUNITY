<?php

use App\Enums\Role;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

/*
 * Admin preview of a public page (contract §4.5): signed, signed-in, authorised by PublicPagePolicy::update,
 * uncached, noindex, in the requested locale and hero variant.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

function previewUrl(string $page = 'home', array $query = ['locale' => 'fr', 'variant' => 'b']): string
{
    return URL::temporarySignedRoute('public.preview', now()->addHour(), ['page' => $page, ...$query]);
}

it('renders the preview for an administrator in the requested locale and variant', function (): void {
    asAdmin();

    $this->get(previewUrl())
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/Page', false)
            ->where('pageKey', 'home')
            ->where('app.locale', 'fr')
            ->where('preview.variant', 'b')
            ->where('preview.locale', 'fr')
            ->where('preview.hidden_count', fn (int $count): bool => $count >= 1)
            ->where('sections', fn ($sections): bool => collect($sections)->contains(fn (array $section): bool => ($section['hidden'] ?? false) === true)));
});

it('lets the media cell preview pages', function (): void {
    $this->actingAs(createUser(Role::MediaCell))->get(previewUrl('about'))->assertOk();
});

it('refuses members without the page permission', function (Role $role): void {
    $this->actingAs(createUser($role))->get(previewUrl())->assertForbidden();
})->with([Role::Teacher, Role::Student, Role::Partner, Role::InstitutionAdmin]);

it('refuses unsigned and expired preview links', function (): void {
    asAdmin();

    $this->get(route('public.preview', ['page' => 'home']))->assertForbidden();

    $expired = URL::temporarySignedRoute('public.preview', now()->subMinute(), ['page' => 'home']);
    $this->get($expired)->assertForbidden();
});

it('sends guests to the login page', function (): void {
    $this->get(previewUrl())->assertRedirect(route('login'));
});

it('answers 404 for an unknown page key', function (): void {
    asAdmin();

    $this->get(previewUrl('unknown'))->assertNotFound();
});
