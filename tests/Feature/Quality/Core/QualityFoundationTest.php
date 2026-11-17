<?php

use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\AccountStatus;
use App\Enums\DevicePlatform;
use App\Enums\Role;
use App\Enums\SearchType;
use App\Filament\Admin\Pages\Reports;
use App\Filament\Admin\Widgets\InsightsOverview;
use App\Filament\Admin\Widgets\InsightsTrendsChart;
use App\Filament\Shared\Pages\Search\GlobalSearchPage;
use App\Filament\Support\AsrGlobalSearchProvider;
use App\Http\Middleware\EnsureApiAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Device;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Search\Contracts\SearchSource;
use App\Support\Search\SearchTerm;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/*
 * Phase 9 foundation (contract §2-5, §8, §10, §15): enums, the devices table and model, the device policy, the new
 * permissions, SearchTerm, the stubs of every track, the API routes and limiters, the security headers wiring and the
 * privacy wiring of devices and API tokens.
 */

it('labels the new enums in every locale and maps each search type to its source', function (): void {
    foreach (['ar', 'fr', 'en'] as $locale) {
        app()->setLocale($locale);

        foreach ([...DevicePlatform::cases(), ...SearchType::cases()] as $case) {
            expect($case->getLabel())->not->toStartWith('enums.');
        }
    }

    expect(DevicePlatform::values())->toBe(['android', 'ios', 'web'])
        ->and(SearchType::values())->toBe(['spaces', 'posts', 'events', 'initiatives', 'projects', 'news', 'talents', 'announcements'])
        ->and(SearchType::Spaces->feature())->toBe('community')
        ->and(SearchType::Posts->feature())->toBe('community')
        ->and(SearchType::Talents->feature())->toBe('talents');

    foreach (SearchType::cases() as $type) {
        expect($type->getIcon())->not->toBeNull()
            ->and(class_implements($type->sourceClass()))->toContain(SearchSource::class)
            ->and($type->source()->type())->toBe($type);
    }
});

it('stores devices with a unique hidden token, cascading from the member and the access token', function (): void {
    expect(Schema::hasColumns('devices', ['id', 'uuid', 'user_id', 'personal_access_token_id', 'platform', 'token', 'name', 'last_seen_at', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasIndex('devices', ['user_id', 'last_seen_at']))->toBeTrue()
        ->and(Schema::hasIndex('devices', ['token'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('spaces', ['institution_id', 'name']))->toBeTrue()
        ->and(Schema::hasIndex('talent_profiles', ['institution_id', 'headline']))->toBeTrue();

    $user = createUser(Role::Student);
    $token = $user->createToken('Pixel 8', ['mobile']);
    $device = Device::factory()->ios()->create([
        'user_id' => $user->getKey(),
        'personal_access_token_id' => $token->accessToken->getKey(),
    ]);
    $other = Device::factory()->web()->create(['user_id' => $user->getKey()]);

    expect($device->uuid)->toBeString()->and($device->getRouteKeyName())->toBe('uuid')
        ->and($device->platform)->toBe(DevicePlatform::Ios)
        ->and(strlen($device->token))->toBe(152)
        ->and($device->toArray())->not->toHaveKey('token')
        ->and($device->user->is($user))->toBeTrue()
        ->and($device->accessToken?->is($token->accessToken))->toBeTrue()
        ->and($user->devices()->count())->toBe(2);

    expect(fn () => Device::factory()->create(['token' => $device->token]))->toThrow(QueryException::class);

    $token->accessToken->delete();

    expect(Device::query()->whereKey($device->getKey())->exists())->toBeFalse()
        ->and(Device::query()->whereKey($other->getKey())->exists())->toBeTrue();
});

it('lets each member manage only their own devices', function (): void {
    $owner = createUser(Role::Student);
    $device = Device::factory()->create(['user_id' => $owner->getKey()]);

    $users = [
        'owner' => $owner,
        'student' => createUser(Role::Student),
        'admin' => createUser(Role::Admin),
        'institution_admin' => createUser(Role::InstitutionAdmin),
    ];

    foreach ($users as $label => $user) {
        $isOwner = $label === 'owner';
        $gate = Gate::forUser($user);

        expect($gate->allows('viewAny', Device::class))->toBeTrue()
            ->and($gate->allows('create', Device::class))->toBeTrue()
            ->and($gate->allows('view', $device))->toBe($isOwner)
            ->and($gate->allows('update', $device))->toBe($isOwner)
            ->and($gate->allows('delete', $device))->toBe($isOwner);
    }

    $suspended = createUser(Role::Student, ['status' => AccountStatus::Suspended]);

    expect(Gate::forUser($suspended)->allows('viewAny', Device::class))->toBeFalse();
});

it('gives View:Insights and View:Reports to administrators and institution administrators only', function (): void {
    $permissions = fn (Role $role) => RoleModel::findByName($role->value)->permissions->pluck('name');

    expect(config('asr-permissions.groups.reports'))->toBe(['View:ConversionFunnel', 'View:Insights', 'View:Reports'])
        ->and($permissions(Role::Admin))->toContain('View:Insights', 'View:Reports')
        ->and($permissions(Role::InstitutionAdmin))->toContain('View:Insights', 'View:Reports')
        ->and($permissions(Role::InstitutionAdmin))->not->toContain('View:ConversionFunnel');

    foreach ([Role::MediaCell, Role::Teacher, Role::Student, Role::Partner] as $role) {
        expect($permissions($role))->not->toContain('View:Insights')->not->toContain('View:Reports');
    }

    expect(config('filament-shield.custom_permissions'))->toHaveKey('View:Insights')
        ->and(config('filament-shield.pages.exclude'))->toContain(GlobalSearchPage::class)
        ->and(config('filament-shield.widgets.exclude'))->toContain(InsightsOverview::class, InsightsTrendsChart::class)
        ->and(Artisan::call('asr:permissions-matrix', ['--check' => true]))->toBe(0);

    foreach (['ar', 'fr', 'en'] as $locale) {
        foreach (['view_insights', 'view_reports'] as $key) {
            expect(__("asr.permission_labels.{$key}", [], $locale))->not->toBe("asr.permission_labels.{$key}");
        }
    }
});

it('bounds, normalises and escapes search terms', function (): void {
    expect(SearchTerm::from(null))->toBeNull()
        ->and(SearchTerm::from(''))->toBeNull()
        ->and(SearchTerm::from('  a  '))->toBeNull()
        ->and(SearchTerm::from(str_repeat('ز', 101)))->toBeNull()
        ->and(SearchTerm::from(str_repeat('ز', 100))?->value())->toBe(str_repeat('ز', 100))
        ->and(SearchTerm::from("  زيتون \n\t  الجنوب "))->not->toBeNull()
        ->and(SearchTerm::from("  زيتون \n\t  الجنوب ")?->value())->toBe('زيتون الجنوب')
        ->and(SearchTerm::from('ab')?->likePattern())->toBe('%ab%')
        ->and(SearchTerm::from('50%_a\\b')?->likePattern())->toBe('%50\\%\\_a\\\\b%');
});

it('matches LIKE wildcards literally through apply()', function (): void {
    CurrentInstitution::instance()->runUnrestricted(function (): void {
        foreach (['نسبة 100% زيتون', 'نسبة 1000 زيتون', 'رمز a_b', 'رمز axb', 'مسار c\\d', 'مسار cd'] as $name) {
            User::factory()->student()->create(['name_ar' => $name]);
        }
    });

    $names = fn (string $raw): array => CurrentInstitution::instance()->runUnrestricted(
        fn (): array => SearchTerm::from($raw)?->apply(User::query(), ['users.name_ar', 'users.name'])->orderBy('name_ar')->pluck('name_ar')->all() ?? [],
    );

    expect($names('100%'))->toBe(['نسبة 100% زيتون'])
        ->and($names('a_b'))->toBe(['رمز a_b'])
        ->and($names('c\\d'))->toBe(['مسار c\\d'])
        ->and($names('زيتون'))->toHaveCount(2);

    expect(fn () => SearchTerm::from('ab')?->apply(User::query(), ['name; drop table users']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => SearchTerm::from('ab')?->apply(User::query(), []))->toThrow(InvalidArgumentException::class);
});

it('serves the stub search page in the four panels and the Reports page to holders of View:Reports', function (): void {
    $world = QualityWorld::create();

    foreach (['student' => $world->member['a'], 'teacher' => $world->teacher['a'], 'admin' => $world->national, 'partner' => $world->partner] as $panel => $user) {
        actingAs($user);
        get(GlobalSearchPage::getUrl(panel: $panel))->assertOk();
    }

    foreach ([$world->national, $world->admin['a']] as $user) {
        actingAs($user);
        get(Reports::getUrl(panel: 'admin'))->assertOk()->assertSee(__('navigation.pages.reports'));
    }

    actingAs($world->mediaCell);
    get(Reports::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($world->member['a']);
    expect(get('/admin/reports')->status())->not->toBe(200);

    expect(GlobalSearchPage::getUrl(panel: 'partner'))->toEndWith('/partner/search')
        ->and(Reports::getUrl(panel: 'admin'))->toEndWith('/admin/reports')
        ->and(Filament::getPanel('student')->getGlobalSearchProvider())->toBeInstanceOf(AsrGlobalSearchProvider::class);
});

it('shows the insights widgets only with View:Insights', function (): void {
    $world = QualityWorld::create();

    foreach ([[$world->national, true], [$world->admin['a'], true], [$world->mediaCell, false]] as [$user, $allowed]) {
        actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        expect(InsightsOverview::canView())->toBe($allowed)
            ->and(InsightsTrendsChart::canView())->toBe($allowed);
    }
});

it('registers the v1 API routes with their middleware and limiters', function (): void {
    $stack = ['auth:sanctum', EnsureApiAccountIsActive::class, 'institution', 'throttle:api'];

    $routes = [
        'api.v1.tokens.store' => ['POST', 'api/v1/tokens'],
        'api.v1.tokens.destroy' => ['DELETE', 'api/v1/tokens/current'],
        'api.v1.me' => ['GET', 'api/v1/me'],
        'api.v1.devices.store' => ['POST', 'api/v1/devices'],
        'api.v1.devices.destroy' => ['DELETE', 'api/v1/devices/{device}'],
        'api.v1.notifications.index' => ['GET', 'api/v1/notifications'],
        'api.v1.notifications.read' => ['POST', 'api/v1/notifications/{id}/read'],
    ];

    foreach ($routes as $name => [$method, $uri]) {
        $route = Route::getRoutes()->getByName($name);

        expect($route)->not->toBeNull()
            ->and($route->uri())->toBe($uri)
            ->and($route->methods())->toContain($method);

        $middleware = $route->gatherMiddleware();

        if ($name === 'api.v1.tokens.store') {
            expect($middleware)->toContain('api', 'throttle:api-tokens')->not->toContain('auth:sanctum');
        } else {
            expect($middleware)->toContain('api', ...$stack);
        }
    }

    expect(Route::getRoutes()->getByName('api.v1.devices.destroy')->bindingFieldFor('device'))->toBe('uuid')
        ->and(collect(Route::getRoutes()->getRoutes())->first(fn ($route) => $route->uri() === 'api/user'))->toBeNull()
        ->and(RateLimiter::limiter('api'))->not->toBeNull()
        ->and(RateLimiter::limiter('api-tokens'))->not->toBeNull();

    getJson('/api/v1/me')->assertUnauthorized();
    deleteJson('/api/v1/tokens/current')->assertUnauthorized();
});

it('refuses API calls of accounts that are not active', function (AccountStatus $status): void {
    Sanctum::actingAs(createUser(Role::Student, ['status' => $status]), ['mobile']);

    getJson('/api/v1/me')->assertForbidden()->assertJson(['message' => __('api.inactive')]);
})->with([AccountStatus::Pending, AccountStatus::Suspended, AccountStatus::Rejected]);

it('lets active accounts through the API account check', function (): void {
    Sanctum::actingAs(createUser(Role::Student), ['mobile']);

    expect(getJson('/api/v1/me')->status())->not->toBeIn([401, 403]);
});

it('wires the security headers middleware on the web, api and panel stacks', function (): void {
    $groups = app('router')->getMiddlewareGroups();

    expect($groups['web'])->toContain(SecurityHeaders::class)
        ->and($groups['api'])->toContain(SecurityHeaders::class);

    foreach (['admin', 'teacher', 'student', 'partner'] as $panel) {
        expect(Filament::getPanel($panel)->getMiddleware())->toContain(SecurityHeaders::class);
    }
});

it('exports devices and API tokens without secrets and purges them with the account', function (): void {
    $user = createUser(Role::Student);
    $token = $user->createToken('هاتف أمينة', ['mobile'], now()->addDays(90));
    $device = Device::factory()->create([
        'user_id' => $user->getKey(),
        'personal_access_token_id' => $token->accessToken->getKey(),
        'name' => 'هاتف أمينة',
    ]);
    Device::factory()->web()->create(['user_id' => $user->getKey()]);

    $export = app(ExportPersonalData::class)->handle($user);
    $json = json_encode($export, JSON_UNESCAPED_UNICODE);

    expect($export['devices'])->toHaveCount(2)
        ->and($export['devices'][0])->toHaveKeys(['platform', 'name', 'created_at', 'last_seen_at'])
        ->and($export['devices'][0])->not->toHaveKey('token')
        ->and($export['api_tokens'])->toHaveCount(1)
        ->and($export['api_tokens'][0])->toHaveKeys(['name', 'created_at', 'last_used_at', 'expires_at'])
        ->and($export['api_tokens'][0]['expires_at'])->not->toBeNull()
        ->and($json)->not->toContain($device->token)
        ->and($json)->not->toContain($token->accessToken->token)
        ->and($json)->not->toContain(explode('|', $token->plainTextToken)[1]);

    $user->delete();
    app(PurgeDeletedAccount::class)->handle($user);

    expect(Device::query()->where('user_id', $user->getKey())->exists())->toBeFalse()
        ->and(PersonalAccessToken::query()->where('tokenable_id', $user->getKey())->exists())->toBeFalse();
});
