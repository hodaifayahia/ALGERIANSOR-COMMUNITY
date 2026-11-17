<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Models\Faculty;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\SiteChrome;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Cache;

/*
 * Rule R1 (contract P3-M, §2.4): public builds are computed unrestricted, so a cold cache filled by a signed-in member
 * of institution B, or by a national admin viewing B, stores exactly what a guest would get.
 */

beforeEach(function (): void {
    // Builds stamp `generated_at`: two cold builds straddling a second boundary must still compare equal.
    $this->freezeSecond();
    $this->seed(PublicSiteSeeder::class);
});

/**
 * The cached page build and site chrome of the Arabic home page after one cold-cache request by the given visitor.
 *
 * @return array{page: mixed, chrome: mixed}
 */
function coldCacheHome(?Closure $signIn = null): array
{
    Cache::flush();
    ContentVersion::bump();

    if ($signIn !== null) {
        $signIn();
    }

    test()->get('/')->assertOk();

    $cached = [
        'page' => Cache::get(PublicPageBuilder::cacheKey(PublicPageKey::Home, Locale::Ar, 'a')),
        'chrome' => Cache::get(SiteChrome::cacheKey(Locale::Ar)),
    ];

    auth()->logout();
    test()->flushSession();

    return $cached;
}

it('caches the same home page and chrome for a guest and for a student of institution B', function (): void {
    $institutionB = createInstitution();
    Faculty::factory()->create(['institution_id' => $institutionB->id]);
    $student = createUser(Role::Student, ['institution_id' => $institutionB->id, 'locale' => Locale::Ar]);

    $guest = coldCacheHome();
    $member = coldCacheHome(fn () => test()->actingAs($student));

    expect($guest['page'])->not->toBeNull()
        ->and($guest['chrome'])->not->toBeNull()
        ->and($member['page'])->toEqual($guest['page'])
        ->and($member['chrome'])->toEqual($guest['chrome']);
});

it('caches the same home page for a national admin viewing institution B', function (): void {
    $institutionB = createInstitution();
    $admin = createUser(Role::Admin, ['locale' => Locale::Ar]);

    $guest = coldCacheHome();
    $national = coldCacheHome(function () use ($admin, $institutionB): void {
        test()->actingAs($admin)->withSession([CurrentInstitution::SESSION_KEY => $institutionB->id]);
    });

    expect($national['page'])->toEqual($guest['page'])
        ->and($national['chrome'])->toEqual($guest['chrome']);
});

it('builds platform-wide data even inside a restricted institution context', function (): void {
    $institutionB = createInstitution();

    $unrestricted = app(PublicPageBuilder::class)->build(PublicPageKey::About, Locale::Fr, 'a', preview: true);
    $restricted = app(CurrentInstitution::class)->runFor(
        $institutionB,
        fn (): array => app(PublicPageBuilder::class)->build(PublicPageKey::About, Locale::Fr, 'a', preview: true),
    );

    expect($restricted)->toEqual($unrestricted)
        ->and(app(SiteChrome::class)->toArray(request(), 'fr')['company']['university']['name'])->toBe('Université de Ghardaïa');
});
