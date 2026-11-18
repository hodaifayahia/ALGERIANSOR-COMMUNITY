<?php

use App\Models\Device;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
 * Mobile API v1 hardening (docs/api.md, Phase 9 contract §8.3): the general per-member limiter, the panel access rule
 * on every authenticated route, pagination of the notifications and the shape of a notification marked as read.
 */

beforeEach(function (): void {
    RateLimiter::clear('api-tokens');
});

/**
 * Signs a device in through the API and returns the plain-text bearer token.
 */
function hardeningApiToken(User $user, string $device = 'Pixel 8'): string
{
    return postJson('/api/v1/tokens', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => $device,
    ])->assertCreated()->json('token');
}

/**
 * @return array<string, string>
 */
function hardeningBearer(string $token): array
{
    return ['Authorization' => 'Bearer '.$token];
}

/**
 * The guards remember the user of the previous request in the same test: forget them between calls.
 */
function hardeningFreshAuth(): void
{
    app('auth')->forgetGuards();
}

function hardeningNotification(User $user, string $title, ?string $url = null): void
{
    Notification::make()
        ->title($title)
        ->body('نص <b>الإشعار</b>')
        ->viewData(['category' => 'events'])
        ->actions($url === null ? [] : [Action::make('open')->url($url)])
        ->sendToDatabase($user, isEventDispatched: false);
}

it('answers 429 with Retry-After once the per-member limit is exceeded', function (): void {
    config(['asr.api.per_minute' => 3]);
    $user = User::factory()->student()->create();
    $other = User::factory()->student()->create();
    $token = hardeningApiToken($user);
    $otherToken = hardeningApiToken($other);

    foreach (range(1, 3) as $attempt) {
        hardeningFreshAuth();
        getJson('/api/v1/notifications', hardeningBearer($token))->assertOk();
    }

    hardeningFreshAuth();
    $response = getJson('/api/v1/notifications', hardeningBearer($token))->assertTooManyRequests();

    expect($response->headers->get('Retry-After'))->not->toBeNull()
        ->and((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)->toBeLessThanOrEqual(60);

    hardeningFreshAuth();
    getJson('/api/v1/me', hardeningBearer($otherToken))->assertOk();
});

it('refuses a token issued before the account became inactive on every authenticated route', function (array $change, string $method, string $route): void {
    $user = User::factory()->student()->create();
    $token = hardeningApiToken($user);
    hardeningFreshAuth();
    $device = Device::factory()->for($user)->create();
    hardeningNotification($user, 'تذكير');
    $notification = $user->notifications()->sole();

    $user->forceFill($change)->save();

    $uri = strtr($route, ['{device}' => $device->uuid, '{notification}' => $notification->id]);
    $payload = $route === '/api/v1/devices' ? ['token' => 'fcm-new', 'platform' => 'android'] : [];

    $this->json($method, $uri, $payload, hardeningBearer($token))
        ->assertForbidden()
        ->assertJsonPath('message', __('api.inactive'));

    expect(PersonalAccessToken::findToken($token))->not->toBeNull()
        ->and(Device::query()->whereKey($device->id)->exists())->toBeTrue()
        ->and(Device::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($notification->fresh()->read_at)->toBeNull();
})->with([
    'suspended' => [['status' => 'suspended']],
    'pending' => [['status' => 'pending']],
    'unverified' => [['email_verified_at' => null]],
])->with([
    'logout' => ['DELETE', '/api/v1/tokens/current'],
    'me' => ['GET', '/api/v1/me'],
    'register device' => ['POST', '/api/v1/devices'],
    'delete device' => ['DELETE', '/api/v1/devices/{device}'],
    'notifications' => ['GET', '/api/v1/notifications'],
    'mark as read' => ['POST', '/api/v1/notifications/{notification}/read'],
]);

it('returns the second page of the notifications with matching meta and links', function (): void {
    $user = User::factory()->student()->create();

    foreach (range(1, 3) as $i) {
        hardeningNotification($user, 'رسالة '.$i);
        $this->travel(1)->minutes();
    }

    $response = getJson('/api/v1/notifications?per_page=2&page=2', hardeningBearer(hardeningApiToken($user)))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'رسالة 1')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.from', 3)
        ->assertJsonPath('meta.to', 3)
        ->assertJsonPath('meta.unread_count', 3)
        ->assertJsonPath('links.next', null);

    expect($response->json('links.prev'))->toContain('page=1')->toContain('per_page=2');
});

it('returns the full documented notification when marking it as read', function (): void {
    $this->freezeSecond();
    $user = User::factory()->student()->create();
    hardeningNotification($user, 'تذكير **بالفعالية**', '/student');
    $notification = $user->notifications()->sole();

    $response = postJson('/api/v1/notifications/'.$notification->id.'/read', [], hardeningBearer(hardeningApiToken($user)))
        ->assertOk()
        ->assertJsonPath('data.id', $notification->id)
        ->assertJsonPath('data.category', 'events')
        ->assertJsonPath('data.title', 'تذكير بالفعالية')
        ->assertJsonPath('data.body', 'نص الإشعار')
        ->assertJsonPath('data.url', url('/student'))
        ->assertJsonPath('data.read_at', now()->toIso8601String())
        ->assertJsonPath('data.created_at', $notification->created_at->toIso8601String());

    expect(array_keys($response->json()))->toBe(['data'])
        ->and(array_keys($response->json('data')))->toBe(['id', 'category', 'title', 'body', 'url', 'read_at', 'created_at']);
});
