<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\Device;
use App\Models\User;
use App\Support\Api\ApiTokenIssuer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
 * Mobile API v1 (Phase 9 contract §6.3, §8.3, §13 p9-security, ADR P9-G/H): tokens with 2FA and expiry, logout,
 * `me`, devices and notifications.
 */

beforeEach(function (): void {
    RateLimiter::clear('api-tokens');
});

/**
 * Signs a device in through the API and returns the plain-text bearer token.
 */
function apiToken(User $user, string $device = 'Pixel 8'): string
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
function bearer(string $token): array
{
    return ['Authorization' => 'Bearer '.$token];
}

/**
 * The guards remember the user of the previous request in the same test: forget them between calls.
 */
function freshAuth(): void
{
    app('auth')->forgetGuards();
}

function databaseNotification(User $user, string $title = 'تذكير **بالفعالية**', ?string $url = null): void
{
    Notification::make()
        ->title($title)
        ->body('نص <b>الإشعار</b>')
        ->viewData(['category' => 'events'])
        ->actions($url === null ? [] : [Action::make('open')->url($url)])
        ->sendToDatabase($user, isEventDispatched: false);
}

describe('tokens', function (): void {
    it('issues an expiring mobile token for valid credentials', function (): void {
        $user = User::factory()->student()->create();

        $response = postJson('/api/v1/tokens', [
            'email' => Str::upper($user->email),
            'password' => 'password',
            'device_name' => 'Pixel 8',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.uuid', $user->uuid)
            ->assertJsonPath('user.role.value', 'student');

        $token = PersonalAccessToken::findToken($response->json('token'));

        expect($token)->not->toBeNull()
            ->and($token->name)->toBe('Pixel 8')
            ->and($token->abilities)->toBe([ApiTokenIssuer::ABILITY])
            ->and($token->expires_at->isSameDay(now()->addDays(90)))->toBeTrue()
            ->and($response->json('expires_at'))->not->toBeNull()
            ->and($response->json('user'))->not->toHaveKeys(['id', 'phone', 'institution_id']);
    });

    it('answers a wrong password exactly like an unknown e-mail address', function (): void {
        $user = User::factory()->student()->create();

        $wrong = postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'nope', 'device_name' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $unknown = postJson('/api/v1/tokens', ['email' => 'nobody@example.org', 'password' => 'nope', 'device_name' => 'x'])
            ->assertUnprocessable();

        expect($wrong->json('errors.email'))->toBe($unknown->json('errors.email'))
            ->and($wrong->json('errors.email.0'))->toBe(__('auth.failed'))
            ->and(PersonalAccessToken::query()->count())->toBe(0);
    });

    it('refuses accounts that may not use the panels', function (string $state): void {
        $user = User::factory()->student()->{$state}()->create();

        postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'x'])
            ->assertForbidden()
            ->assertJsonPath('message', __('api.inactive'));

        expect(PersonalAccessToken::query()->count())->toBe(0);
    })->with(['pending', 'suspended', 'rejected', 'unverified']);

    it('requires a valid second factor when two-factor authentication is confirmed', function (): void {
        $user = User::factory()->student()->withTwoFactor()->create();
        $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'x'];

        postJson('/api/v1/tokens', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('api.two_factor_required'));

        postJson('/api/v1/tokens', [...$payload, 'code' => '000000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('api.two_factor_invalid'));

        postJson('/api/v1/tokens', [...$payload, 'recovery_code' => 'not-a-code'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.recovery_code.0', __('api.two_factor_invalid'));

        expect(PersonalAccessToken::query()->count())->toBe(0);

        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        postJson('/api/v1/tokens', [...$payload, 'code' => app(Google2FA::class)->getCurrentOtp($secret)])
            ->assertCreated();
    });

    it('accepts a recovery code once', function (): void {
        $user = User::factory()->student()->withTwoFactor()->create();
        $code = $user->recoveryCodes()[0];
        $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'x', 'recovery_code' => $code];

        postJson('/api/v1/tokens', $payload)->assertCreated();

        expect($user->fresh()->recoveryCodes())->not->toContain($code)->toHaveCount(8);

        RateLimiter::clear('api-tokens');
        postJson('/api/v1/tokens', $payload)->assertUnprocessable();
    });

    it('throttles sign-in attempts', function (): void {
        $user = User::factory()->student()->create();

        foreach (range(1, 5) as $attempt) {
            postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'nope', 'device_name' => 'x'])->assertUnprocessable();
        }

        postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'x'])->assertTooManyRequests();
    });

    it('validates the request', function (): void {
        postJson('/api/v1/tokens', ['email' => 'not-an-email', 'device_name' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    });

    it('revokes the current token and the devices it registered on logout', function (): void {
        $user = User::factory()->student()->create();
        $token = apiToken($user);
        $other = apiToken($user, 'iPad');

        postJson('/api/v1/devices', ['token' => 'fcm-1', 'platform' => 'android'], bearer($token))->assertCreated();
        freshAuth();
        postJson('/api/v1/devices', ['token' => 'fcm-2', 'platform' => 'ios'], bearer($other))->assertCreated();
        freshAuth();

        deleteJson('/api/v1/tokens/current', [], bearer($token))->assertNoContent();
        freshAuth();

        getJson('/api/v1/me', bearer($token))->assertUnauthorized();
        freshAuth();
        getJson('/api/v1/me', bearer($other))->assertOk();

        expect(Device::query()->pluck('token')->all())->toBe(['fcm-2']);
    });

    it('rejects an expired token', function (): void {
        $user = User::factory()->student()->create();
        $token = apiToken($user);

        $this->travel(91)->days();

        getJson('/api/v1/me', bearer($token))->assertUnauthorized();
    });

    it('refuses a valid token of an account that was suspended since', function (): void {
        $user = User::factory()->student()->create();
        $token = apiToken($user);

        $user->forceFill(['status' => 'suspended'])->save();

        getJson('/api/v1/me', bearer($token))->assertForbidden()->assertJsonPath('message', __('api.inactive'));
    });

    it('revokes every token and its devices when the password is reset', function (): void {
        $user = User::factory()->student()->create();
        $token = apiToken($user);
        postJson('/api/v1/devices', ['token' => 'fcm-1', 'platform' => 'android'], bearer($token))->assertCreated();
        apiToken($user, 'iPad');

        app(ResetUserPassword::class)->reset($user, ['password' => 'N3w-Passw0rd!x', 'password_confirmation' => 'N3w-Passw0rd!x']);

        expect($user->tokens()->count())->toBe(0)
            ->and($user->devices()->count())->toBe(0);
    });
});

it('rejects every authenticated endpoint without a token', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['DELETE', '/api/v1/tokens/current'],
    ['GET', '/api/v1/me'],
    ['POST', '/api/v1/devices'],
    ['DELETE', '/api/v1/devices/'.Str::uuid()],
    ['GET', '/api/v1/notifications'],
    ['POST', '/api/v1/notifications/'.Str::uuid().'/read'],
]);

it('describes the signed-in member without private data', function (): void {
    $user = User::factory()->teacher()->create();
    databaseNotification($user);

    $response = getJson('/api/v1/me', bearer(apiToken($user)))
        ->assertOk()
        ->assertJsonPath('data.uuid', $user->uuid)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.role.value', 'teacher')
        ->assertJsonPath('data.institution.uuid', $user->institution->uuid)
        ->assertJsonPath('data.unread_notifications', 1);

    expect(array_keys($response->json('data')))->toBe(['uuid', 'name', 'name_ar', 'email', 'locale', 'role', 'institution', 'avatar_url', 'unread_notifications'])
        ->and($response->json('data.institution'))->toHaveKeys(['uuid', 'name'])->not->toHaveKey('id');
});

describe('devices', function (): void {
    it('registers a device, then re-binds an existing token without duplicating it', function (): void {
        $first = User::factory()->student()->create();
        $second = User::factory()->student()->create();
        $firstToken = apiToken($first);
        $secondToken = apiToken($second);

        $created = postJson('/api/v1/devices', ['token' => 'fcm-shared', 'platform' => 'android', 'name' => 'Galaxy'], bearer($firstToken))
            ->assertCreated()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.name', 'Galaxy');

        expect($created->json('data'))->not->toHaveKey('token')
            ->and($created->getContent())->not->toContain('fcm-shared');

        freshAuth();
        postJson('/api/v1/devices', ['token' => 'fcm-shared', 'platform' => 'android'], bearer($firstToken))->assertOk();
        freshAuth();
        postJson('/api/v1/devices', ['token' => 'fcm-shared', 'platform' => 'ios', 'name' => 'iPhone'], bearer($secondToken))
            ->assertOk()
            ->assertJsonPath('data.uuid', $created->json('data.uuid'));

        $device = Device::query()->sole();

        expect($device->user_id)->toBe($second->id)
            ->and($device->personal_access_token_id)->toBe(PersonalAccessToken::findToken($secondToken)->id)
            ->and($device->platform->value)->toBe('ios');
    });

    it('keeps at most ten devices per member, dropping the least recently seen', function (): void {
        $user = User::factory()->student()->create();
        $oldest = Device::factory()->for($user)->create(['last_seen_at' => now()->subYear()]);
        Device::factory()->count(9)->for($user)->create(['last_seen_at' => now()->subDay()]);

        postJson('/api/v1/devices', ['token' => 'fcm-new', 'platform' => 'web'], bearer(apiToken($user)))->assertCreated();

        expect($user->devices()->count())->toBe(10)
            ->and(Device::query()->whereKey($oldest->id)->exists())->toBeFalse();
    });

    it('validates the device', function (): void {
        postJson('/api/v1/devices', ['token' => str_repeat('a', 513), 'platform' => 'symbian'], bearer(apiToken(User::factory()->student()->create())))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token', 'platform']);
    });

    it('deletes only the member\'s own devices', function (): void {
        $user = User::factory()->student()->create();
        $own = Device::factory()->for($user)->create();
        $foreign = Device::factory()->for(User::factory()->student())->create();
        $token = apiToken($user);

        deleteJson('/api/v1/devices/'.$foreign->uuid, [], bearer($token))->assertNotFound();
        freshAuth();
        $unknown = deleteJson('/api/v1/devices/'.Str::uuid(), [], bearer($token))->assertNotFound();
        expect($unknown->getContent())->not->toContain('App\\\\Models', 'Device');
        freshAuth();
        deleteJson('/api/v1/devices/'.$own->uuid, [], bearer($token))->assertNoContent();

        expect(Device::query()->pluck('id')->all())->toBe([$foreign->id]);
    });
});

describe('notifications', function (): void {
    it('lists the member\'s notifications newest first with the unread count', function (): void {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        foreach (range(1, 3) as $i) {
            databaseNotification($user, 'رسالة '.$i, '/student');
            $this->travel(1)->minutes();
        }

        databaseNotification($other, 'خاص');
        $user->notifications()->latest()->first()->markAsRead();

        $response = getJson('/api/v1/notifications?per_page=2', bearer(apiToken($user)))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.unread_count', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.title', 'رسالة 3')
            ->assertJsonPath('data.0.category', 'events')
            ->assertJsonPath('data.0.body', 'نص الإشعار')
            ->assertJsonPath('data.0.url', url('/student'));

        expect($response->json('data.0.read_at'))->not->toBeNull()
            ->and($response->getContent())->not->toContain('خاص');

        freshAuth();
        getJson('/api/v1/notifications?unread=1', bearer(apiToken($user, 'iPad')))
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.read_at', null);
    });

    it('clamps per_page and drops links to other sites', function (): void {
        $user = User::factory()->student()->create();
        databaseNotification($user, 'خارجي', 'https://evil.example/phish');

        getJson('/api/v1/notifications?per_page=500', bearer(apiToken($user)))
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('data.0.url', null);
    });

    it('marks one of the member\'s notifications as read, never another member\'s', function (): void {
        $user = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        databaseNotification($user);
        databaseNotification($other);
        $token = apiToken($user);

        $foreign = $other->notifications()->sole();
        postJson('/api/v1/notifications/'.$foreign->id.'/read', [], bearer($token))->assertNotFound();
        expect($foreign->fresh()->read_at)->toBeNull();

        $own = $user->notifications()->sole();
        freshAuth();
        postJson('/api/v1/notifications/'.$own->id.'/read', [], bearer($token))
            ->assertOk()
            ->assertJsonPath('data.id', $own->id);

        expect($own->fresh()->read_at)->not->toBeNull();
    });
});
