<?php

use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\Reports;
use App\Filament\Admin\Widgets\InsightsOverview;
use App\Filament\Shared\Pages\Search\GlobalSearchPage;
use App\Models\Export;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

/*
 * Phase 9 cross-track journeys (contract §14, integrator): search in the student and partner panels, the institution
 * administrator's dashboard and attendance export, a mobile client from a two-factor sign-in to logout, a password
 * reset that signs every device out, and the security headers on a panel page.
 */

beforeEach(function (): void {
    RateLimiter::clear('api-tokens');
});

it('lets a student search their institution and see only what the modules show them', function (): void {
    $world = QualityWorld::create();
    $term = QualityWorld::TERM;

    actingAs($world->outsiderA);
    get(GlobalSearchPage::getUrl(['q' => $term], panel: 'student'))
        ->assertOk()
        ->assertSee($world->openSpace['a']->name)
        ->assertDontSee($world->inviteSpace['a']->name)
        ->assertDontSee($term.' B');

    auth()->forgetGuards();
    actingAs($world->member['a']);
    get(GlobalSearchPage::getUrl(['q' => $term], panel: 'student'))
        ->assertOk()
        ->assertSee($world->inviteSpace['a']->name)
        ->assertSee($world->talent['a']->headline)
        ->assertDontSee($term.' B');
});

it('lets a partner find only the talent profiles opened to partners', function (): void {
    $world = QualityWorld::create();
    $world->talent['b']->forceFill(['visibility' => 'partners'])->save();

    actingAs($world->partner);
    get(GlobalSearchPage::getUrl(['q' => QualityWorld::TERM, 'type' => 'talents'], panel: 'partner'))
        ->assertOk()
        ->assertSee($world->talent['b']->headline)
        ->assertDontSee($world->talent['a']->headline)
        ->assertDontSee($world->inviteSpace['b']->name);
});

it('shows an institution administrator the insights and exports the attendance of their institution only', function (): void {
    $world = QualityWorld::create();
    QualityWorld::actingInPanel($world->admin['a'], 'admin');

    $dashboard = get(Dashboard::getUrl(panel: 'admin'))->assertOk();
    expect($dashboard->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")
        ->and($dashboard->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($dashboard->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    Livewire::test(InsightsOverview::class)->assertOk()->assertSee(__('insights.kpis.heading'));

    config(['queue.default' => 'database']);
    $disk = (string) config('filament.default_filesystem_disk');
    Storage::fake($disk === 'public' ? 'local' : $disk);

    Livewire::test(Reports::class)
        ->callAction(TestAction::make('attendance'))
        ->assertHasNoErrors();

    app()->forgetScopedInstances();
    auth()->forgetGuards();
    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--memory' => 4096]);

    expect(DB::table('failed_jobs')->count())->toBe(0);

    $export = Export::query()->latest('id')->firstOrFail();
    $csv = collect($export->getFileDisk()->files($export->getFileDirectory()))
        ->filter(fn (string $file): bool => Str::endsWith($file, '.csv') && ! Str::endsWith($file, 'headers.csv'))
        ->map(fn (string $file): string => (string) $export->getFileDisk()->get($file))
        ->implode('');

    expect($export->completed_at)->not->toBeNull()
        ->and($export->user_id)->toBe($world->admin['a']->id)
        ->and($csv)->toContain(QualityWorld::TERM.' A')
        ->not->toContain(QualityWorld::TERM.' B')
        ->not->toContain($world->member['a']->email);
});

it('takes a mobile client from a two-factor sign-in through a device and a notification to logout', function (): void {
    $user = User::factory()->student()->withTwoFactor()->create();
    $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Pixel 8'];

    postJson('/api/v1/tokens', $payload)->assertUnprocessable()->assertJsonValidationErrors(['code']);

    $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
    $token = postJson('/api/v1/tokens', [...$payload, 'code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertCreated()
        ->json('token');
    $headers = ['Authorization' => 'Bearer '.$token];

    $device = postJson('/api/v1/devices', ['token' => 'fcm-journey', 'platform' => 'android'], $headers)
        ->assertCreated()
        ->json('data.uuid');

    Notification::make()->title('تذكير بالفعالية')->sendToDatabase($user, isEventDispatched: false);

    auth()->forgetGuards();
    getJson('/api/v1/me', $headers)->assertOk()->assertJsonPath('data.unread_notifications', 1);

    auth()->forgetGuards();
    $notification = getJson('/api/v1/notifications', $headers)->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');

    auth()->forgetGuards();
    postJson('/api/v1/notifications/'.$notification.'/read', [], $headers)->assertSuccessful();
    expect($user->fresh()->unreadNotifications()->count())->toBe(0);

    auth()->forgetGuards();
    deleteJson('/api/v1/tokens/current', [], $headers)->assertNoContent();

    expect(PersonalAccessToken::findToken($token))->toBeNull()
        ->and($user->devices()->where('uuid', $device)->exists())->toBeFalse();

    auth()->forgetGuards();
    getJson('/api/v1/me', $headers)->assertUnauthorized();
});

it('signs every mobile device out when the member resets the password', function (): void {
    $user = User::factory()->student()->create();
    $token = postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'Pixel 8'])
        ->assertCreated()
        ->json('token');

    post(route('password.update'), [
        'token' => Password::broker()->createToken($user),
        'email' => $user->email,
        'password' => 'NewOasis2026Pass',
        'password_confirmation' => 'NewOasis2026Pass',
    ])->assertRedirect(route('login'));

    expect($user->tokens()->count())->toBe(0);

    auth()->forgetGuards();
    getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
});
