<?php

use App\Enums\Locale;
use App\Enums\NotificationCategory;
use App\Enums\Role;
use App\Models\Device;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Push\FcmClient;
use App\Support\Push\PushMessage;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;

/*
 * Push through Firebase Cloud Messaging HTTP v1 (Phase 10 contract §6.4, §5.3, §9, §14 p10-server, ADR-127/128).
 * Every Google endpoint is faked; the service account uses a throwaway RSA key written under storage/framework/testing.
 */

const FCM_TEST_OAUTH = 'oauth2.googleapis.com/*';
const FCM_TEST_SEND = 'fcm.googleapis.com/*';

/**
 * Writes a service-account JSON with a fresh RSA key, points the config at it and returns its public key (PEM).
 */
function configureFcmTestCredentials(): string
{
    static $keys = null;

    if ($keys === null) {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privatePem);
        $keys = ['private' => $privatePem, 'public' => openssl_pkey_get_details($key)['key']];
    }

    $path = storage_path('framework/testing/fcm-'.Str::random(12).'.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, (string) json_encode([
        'type' => 'service_account',
        'project_id' => 'asr-test',
        'client_email' => 'push@asr-test.iam.gserviceaccount.com',
        'private_key' => $keys['private'],
    ]));

    config(['asr.push.fcm.credentials' => $path, 'asr.push.fcm.project_id' => null]);
    test()->fcmCredentialsPath = $path;

    return $keys['public'];
}

/**
 * @param  array<string, mixed>|null  $sendResponse
 */
function fakeFcm(?array $sendResponse = null, int $status = 200): void
{
    Http::fake([
        FCM_TEST_OAUTH => Http::response(['access_token' => 'ya29.test-access', 'expires_in' => 3600, 'token_type' => 'Bearer']),
        FCM_TEST_SEND => Http::response($sendResponse ?? ['name' => 'projects/asr-test/messages/1'], $status),
    ]);
}

function fcmRequests(string $host): int
{
    return Http::recorded(fn (Request $request): bool => str_contains($request->url(), $host))->count();
}

function base64UrlDecode(string $value): string
{
    return (string) base64_decode(strtr($value, '-_', '+/'));
}

function categorisedProbe(?string $url, string $title = 'عنوان <b>الإشعار</b> &amp; المزيد', string $body = 'نص'): Notification
{
    return new class($url, $title, $body) extends Notification implements CategorisedNotification
    {
        use SendsByPreference;

        public function __construct(private ?string $url, private string $title, private string $body) {}

        public static function category(): NotificationCategory
        {
            return NotificationCategory::Announcements;
        }

        public function toFilament(object $notifiable): FilamentNotification
        {
            $notification = FilamentNotification::make()->title($this->title)->body($this->body);

            return $this->url === null ? $notification : $notification->actions([Action::make('open')->url($this->url)]);
        }
    };
}

afterEach(function (): void {
    if (isset($this->fcmCredentialsPath)) {
        File::delete($this->fcmCredentialsPath);
    }
});

it('stays out of the channels and sends nothing without configuration', function (): void {
    Http::fake();
    config(['asr.push.fcm.credentials' => null]);
    $user = createUser(Role::Student);
    Device::factory()->for($user)->create();

    expect(app(FcmClient::class)->enabled())->toBeFalse()
        ->and(categorisedProbe(null)->via($user))->not->toContain(FcmChannel::class);

    NotificationFacade::sendNow($user, categorisedProbe(null));

    Http::assertNothingSent();
});

it('treats an unreadable or incomplete service account as disabled', function (): void {
    $path = storage_path('framework/testing/fcm-'.Str::random(12).'.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, '{"project_id":"asr-test"}');
    $this->fcmCredentialsPath = $path;

    config(['asr.push.fcm.credentials' => $path]);
    expect(app(FcmClient::class)->enabled())->toBeFalse();

    config(['asr.push.fcm.credentials' => $path.'.missing']);
    expect(app(FcmClient::class)->enabled())->toBeFalse();
});

it('adds the channel only for a member with a device', function (): void {
    configureFcmTestCredentials();
    $user = createUser(Role::Student);

    expect(app(FcmClient::class)->enabled())->toBeTrue()
        ->and(categorisedProbe(null)->via($user))->not->toContain(FcmChannel::class);

    Device::factory()->for($user)->create();

    expect(categorisedProbe(null)->via($user))->toContain(FcmChannel::class);
});

it('signs an RS256 JWT the service account public key verifies', function (): void {
    $publicKey = configureFcmTestCredentials();
    fakeFcm();
    $this->travelTo(now()->startOfMinute());

    $device = Device::factory()->for(createUser(Role::Student))->create();
    expect(app(FcmClient::class)->send($device, new PushMessage('t', 'b', null, 'events')))->toBeTrue();

    Http::assertSent(function (Request $request) use ($publicKey): bool {
        if (! str_contains($request->url(), 'oauth2.googleapis.com/token')) {
            return false;
        }

        expect($request['grant_type'])->toBe('urn:ietf:params:oauth:grant-type:jwt-bearer');

        [$header, $claims, $signature] = explode('.', $request['assertion']);
        $decodedClaims = json_decode(base64UrlDecode($claims), true);

        expect(json_decode(base64UrlDecode($header), true))->toBe(['alg' => 'RS256', 'typ' => 'JWT'])
            ->and($decodedClaims)->toMatchArray([
                'iss' => 'push@asr-test.iam.gserviceaccount.com',
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => now()->getTimestamp(),
                'exp' => now()->getTimestamp() + 3600,
            ])
            ->and(openssl_verify("{$header}.{$claims}", base64UrlDecode($signature), $publicKey, OPENSSL_ALGO_SHA256))->toBe(1);

        return true;
    });
});

it('caches the access token across sends', function (): void {
    configureFcmTestCredentials();
    fakeFcm();
    $device = Device::factory()->for(createUser(Role::Student))->create();
    $client = app(FcmClient::class);

    $client->send($device, new PushMessage('a', 'b', null, 'events'));
    $client->send($device, new PushMessage('c', 'd', null, 'events'));

    expect(fcmRequests('oauth2.googleapis.com'))->toBe(1)
        ->and(fcmRequests('fcm.googleapis.com'))->toBe(2);
});

it('sends the HTTP v1 payload to the project of the service account', function (): void {
    configureFcmTestCredentials();
    fakeFcm();
    $device = Device::factory()->for(createUser(Role::Student))->create(['token' => 'fcm-token-1']);

    app(FcmClient::class)->send($device, new PushMessage('عنوان', 'نص', null, 'events'));

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://fcm.googleapis.com/v1/projects/asr-test/messages:send'
        && $request->hasHeader('Authorization', 'Bearer ya29.test-access')
        && $request->data() === ['message' => [
            'token' => 'fcm-token-1',
            'notification' => ['title' => 'عنوان', 'body' => 'نص'],
            'data' => ['url' => '', 'category' => 'events'],
            'android' => ['priority' => 'HIGH', 'notification' => ['channel_id' => 'asr_default', 'color' => '#0E7C86']],
        ]]);
});

it('refreshes the access token and retries once on 401', function (): void {
    configureFcmTestCredentials();
    Http::fake([
        FCM_TEST_OAUTH => Http::response(['access_token' => 'ya29.test-access', 'expires_in' => 3600]),
        FCM_TEST_SEND => Http::sequence()->push(['error' => ['status' => 'UNAUTHENTICATED']], 401)->push(['name' => 'x'], 200),
    ]);
    $device = Device::factory()->for(createUser(Role::Student))->create();

    expect(app(FcmClient::class)->send($device, new PushMessage('a', 'b', null, 'events')))->toBeTrue()
        ->and(fcmRequests('oauth2.googleapis.com'))->toBe(2)
        ->and(fcmRequests('fcm.googleapis.com'))->toBe(2);
});

it('deletes a device whose token is dead', function (array $body, int $status): void {
    configureFcmTestCredentials();
    fakeFcm($body, $status);
    $device = Device::factory()->for(createUser(Role::Student))->create();

    expect(app(FcmClient::class)->send($device, new PushMessage('a', 'b', null, 'events')))->toBeFalse()
        ->and($device->fresh())->toBeNull();
})->with([
    'not found' => [['error' => ['status' => 'NOT_FOUND']], 404],
    'unregistered' => [['error' => ['status' => 'INVALID_ARGUMENT', 'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']]]], 400],
    'sender mismatch' => [['error' => ['status' => 'PERMISSION_DENIED', 'details' => [['errorCode' => 'SENDER_ID_MISMATCH']]]], 403],
]);

it('logs other failures without the token and never throws', function (): void {
    configureFcmTestCredentials();
    fakeFcm(['error' => ['status' => 'INTERNAL']], 500);
    Log::spy();
    $device = Device::factory()->for(createUser(Role::Student))->create(['token' => 'fcm-secret-token']);

    expect(app(FcmClient::class)->send($device, new PushMessage('a', 'b', null, 'events')))->toBeFalse()
        ->and($device->fresh())->not->toBeNull();

    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message, array $context): bool => ! str_contains((string) json_encode($context), 'fcm-secret-token')
            && $context['status'] === 500,
    );
});

it('logs a refused OAuth grant and sends nothing', function (): void {
    configureFcmTestCredentials();
    Http::fake([FCM_TEST_OAUTH => Http::response(['error' => 'invalid_grant'], 400), FCM_TEST_SEND => Http::response([])]);
    Log::spy();
    $device = Device::factory()->for(createUser(Role::Student))->create();

    expect(app(FcmClient::class)->send($device, new PushMessage('a', 'b', null, 'events')))->toBeFalse()
        ->and(fcmRequests('fcm.googleapis.com'))->toBe(0);

    Log::shouldHaveReceived('warning')->once();
});

it('pushes a real categorised notification in the member\'s language', function (): void {
    configureFcmTestCredentials();
    fakeFcm();
    $teacher = createUser(Role::Teacher, ['locale' => Locale::Ar]);
    Device::factory()->for($teacher)->create(['token' => 'fcm-teacher']);

    NotificationFacade::sendNow($teacher, new TeacherAccountApproved);

    $expectedTitle = trans('admin.notifications.account_approved.title', [], 'ar');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'messages:send')
        && $request['message']['token'] === 'fcm-teacher'
        && $request['message']['notification']['title'] === $expectedTitle
        && $request['message']['data']['category'] === NotificationCategory::Account->value
        && parse_url($request['message']['data']['url'], PHP_URL_HOST) === parse_url((string) config('app.url'), PHP_URL_HOST));
});

it('builds plain text and keeps only a same-host URL', function (): void {
    $user = createUser(Role::Student);
    $sameHost = rtrim((string) config('app.url'), '/').'/student';

    $message = categorisedProbe($sameHost, body: '<p>'.str_repeat('أ', 300).'</p>')->toFcm($user);

    expect($message->title)->toBe('عنوان الإشعار & المزيد')
        ->and(mb_strlen($message->body))->toBeLessThanOrEqual(183)
        ->and($message->body)->not->toContain('<p>')
        ->and($message->url)->toBe($sameHost)
        ->and($message->category)->toBe('announcements')
        ->and(categorisedProbe('https://evil.example.org/student')->toFcm($user)->url)->toBeNull()
        ->and(categorisedProbe(null)->toFcm($user)->url)->toBeNull();
});

it('pushes only to the member\'s own devices whatever the current institution', function (): void {
    configureFcmTestCredentials();
    fakeFcm();
    $institutionA = createInstitution();
    $institutionB = createInstitution();
    $member = User::factory()->forInstitution($institutionB)->student()->create();
    Device::factory()->for($member)->create(['token' => 'fcm-member-1']);
    Device::factory()->for($member)->create(['token' => 'fcm-member-2']);
    Device::factory()->for(User::factory()->forInstitution($institutionA)->student()->create())->create(['token' => 'fcm-other']);

    CurrentInstitution::instance()->restrictTo($institutionA->id);
    NotificationFacade::sendNow($member, categorisedProbe(null));

    $tokens = Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'messages:send'))
        ->map(fn (array $pair): string => $pair[0]['message']['token'])
        ->sort()
        ->values()
        ->all();

    expect($tokens)->toBe(['fcm-member-1', 'fcm-member-2']);
});
