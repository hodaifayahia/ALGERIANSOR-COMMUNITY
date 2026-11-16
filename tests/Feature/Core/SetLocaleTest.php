<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use STS\FilamentImpersonate\ImpersonateManager;

/*
 * Locale resolution (contract §3): member preference → visitor session → Accept-Language → Arabic.
 * While an administrator impersonates a member, the session choice comes before the member preference.
 * Note: test requests send `Accept-Language: en-us,en;q=0.5` unless a test overrides the header.
 */

beforeEach(function (): void {
    Route::middleware('web')->get('/__tests/locale', fn (): array => [
        'locale' => app()->getLocale(),
        'carbon' => Carbon::getLocale(),
    ]);
});

it('uses the member preference before the session and the browser language', function (): void {
    $member = createUser(Role::Student, ['locale' => Locale::Fr]);

    $this->actingAs($member)
        ->withSession([SetLocale::SESSION_KEY => 'en'])
        ->withHeader('Accept-Language', 'ar')
        ->get('/__tests/locale')
        ->assertOk()
        ->assertExactJson(['locale' => 'fr', 'carbon' => 'fr']);
});

it('uses the language an impersonating administrator chose before the member preference', function (): void {
    $admin = createUser(Role::Admin);
    $member = createUser(Role::Student, ['locale' => Locale::Ar]);

    $this->actingAs($member)
        ->withSession([ImpersonateManager::SESSION_KEY => $admin->getKey(), SetLocale::SESSION_KEY => 'fr'])
        ->withHeader('Accept-Language', 'en')
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'fr', 'carbon' => 'fr']);
});

it('shows an impersonated member in their own language until the administrator chooses one', function (): void {
    $admin = createUser(Role::Admin);
    $member = createUser(Role::Student, ['locale' => Locale::Ar]);

    $this->actingAs($member)
        ->withSession([ImpersonateManager::SESSION_KEY => $admin->getKey()])
        ->withHeader('Accept-Language', 'fr')
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'ar', 'carbon' => 'ar_DZ']);
});

it('uses the visitor session choice before the browser language', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'fr'])
        ->withHeader('Accept-Language', 'en')
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'fr', 'carbon' => 'fr']);
});

it('uses the browser language when the visitor has not chosen one', function (): void {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9,fr;q=0.8,en;q=0.5')
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'fr', 'carbon' => 'fr']);
});

it('ignores an unsupported language stored in the session', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'de'])
        ->withHeader('Accept-Language', 'en-GB,en;q=0.9')
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'en', 'carbon' => 'en']);
});

it('falls back to Arabic with Algerian month names', function (string $acceptLanguage): void {
    $this->withHeader('Accept-Language', $acceptLanguage)
        ->get('/__tests/locale')
        ->assertExactJson(['locale' => 'ar', 'carbon' => 'ar_DZ']);
})->with([
    'no browser language' => [''],
    'only unsupported languages' => ['de-DE,de;q=0.9,es;q=0.8'],
]);

it('renders the panels right-to-left in Arabic and left-to-right in French and English', function (Locale $locale, string $direction): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => $locale]);

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertOk();
    expect($response->getContent())->toMatch("/<html\\s+lang=\"{$locale->value}\"\\s+dir=\"{$direction}\"/");
})->with([
    'Arabic' => [Locale::Ar, 'rtl'],
    'French' => [Locale::Fr, 'ltr'],
    'English' => [Locale::En, 'ltr'],
]);

it('renders panel pages in the member language', function (): void {
    $teacher = createUser(Role::Teacher, ['locale' => Locale::En]);

    $this->actingAs($teacher)
        ->get('/teacher')
        ->assertOk()
        ->assertSee(__('navigation.pages.teacher_dashboard', [], 'en'));
});

it('runs right after the session starts on every panel and in the web group', function (string $panel): void {
    $route = Route::getRoutes()->getByName("filament.{$panel}.pages.dashboard");
    expect($route)->not->toBeNull();

    $middleware = app('router')->gatherRouteMiddleware($route);
    $startSession = array_search(StartSession::class, $middleware, true);

    expect($startSession)->toBeInt()
        ->and($middleware[$startSession + 1] ?? null)->toBe(SetLocale::class)
        ->and(app('router')->getMiddlewareGroups()['web'])
        ->toContain(SetLocale::class, HandleInertiaRequests::class, AddLinkHeadersForPreloadedAssets::class);
})->with(['admin', 'teacher', 'student']);
