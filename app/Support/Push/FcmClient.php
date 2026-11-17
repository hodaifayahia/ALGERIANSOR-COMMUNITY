<?php

namespace App\Support\Push;

use App\Models\Device;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Firebase Cloud Messaging HTTP v1 client (Phase 10 contract §6.4, ADR-127).
 *
 * Authenticates with the service-account JSON named by `asr.push.fcm.credentials` (an RS256 JWT signed with
 * openssl_sign, exchanged for an OAuth access token cached `expires_in - 300` seconds). A 401 forgets the cached token
 * and retries once; a dead registration token (HTTP 404, `UNREGISTERED`, `SENDER_ID_MISMATCH`) deletes the device;
 * any other failure is logged without the token or personal data and never thrown, so the other channels of the
 * notification are unaffected.
 */
#[Singleton]
final class FcmClient
{
    public const string CACHE_KEY = 'asr:fcm:access-token';

    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const array DEAD_TOKEN_CODES = ['UNREGISTERED', 'SENDER_ID_MISMATCH'];

    public function enabled(): bool
    {
        return $this->credentials() !== null;
    }

    public function send(Device $device, PushMessage $message): bool
    {
        $credentials = $this->credentials();

        if ($credentials === null) {
            return false;
        }

        try {
            $response = $this->post($credentials['project_id'], $device, $message);

            if ($response->status() === 401) {
                Cache::forget(self::CACHE_KEY);
                $response = $this->post($credentials['project_id'], $device, $message);
            }
        } catch (Throwable $exception) {
            Log::warning('FCM push failed.', ['reason' => class_basename($exception)]);

            return false;
        }

        if ($response->successful()) {
            return true;
        }

        if ($this->isDeadToken($response)) {
            $device->delete();

            return false;
        }

        Log::warning('FCM push rejected.', [
            'status' => $response->status(),
            'error' => $response->json('error.status'),
        ]);

        return false;
    }

    /**
     * OAuth access token for the FCM scope, from the cache or a fresh JWT-bearer grant.
     *
     * @throws RuntimeException when the credentials are missing or Google refuses the assertion
     */
    protected function accessToken(): string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = $this->credentials() ?? throw new RuntimeException('FCM credentials are not configured.');

        $response = Http::asForm()
            ->acceptJson()
            ->timeout($this->timeout())
            ->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $this->assertion($credentials['client_email'], $credentials['private_key']),
            ]);

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('FCM access token request failed with HTTP '.$response->status().'.');
        }

        $expiresIn = (int) ($response->json('expires_in') ?? 3600);
        Cache::put(self::CACHE_KEY, $token, max(60, $expiresIn - 300));

        return $token;
    }

    private function post(string $projectId, Device $device, PushMessage $message): Response
    {
        return Http::withToken($this->accessToken())
            ->acceptJson()
            ->timeout($this->timeout())
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => [
                    'token' => $device->token,
                    'notification' => [
                        'title' => $message->title,
                        'body' => $message->body,
                    ],
                    'data' => [
                        'url' => $message->url ?? '',
                        'category' => $message->category,
                    ],
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'channel_id' => 'asr_default',
                            'color' => '#0E7C86',
                        ],
                    ],
                ],
            ]);
    }

    private function isDeadToken(Response $response): bool
    {
        if ($response->status() === 404) {
            return true;
        }

        $details = $response->json('error.details');

        if (! is_array($details)) {
            return false;
        }

        foreach ($details as $detail) {
            if (is_array($detail) && in_array($detail['errorCode'] ?? null, self::DEAD_TOKEN_CODES, true)) {
                return true;
            }
        }

        return false;
    }

    private function assertion(string $clientEmail, string $privateKey): string
    {
        $issuedAt = now()->getTimestamp();

        $header = $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url((string) json_encode([
            'iss' => $clientEmail,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ]));

        $signature = '';

        if (! openssl_sign("{$header}.{$claims}", $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('FCM assertion could not be signed.');
        }

        return "{$header}.{$claims}.".$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function timeout(): int
    {
        return max(1, (int) config('asr.push.fcm.timeout', 10));
    }

    /**
     * The service account, or null when push is not configured (no path, unreadable file, invalid JSON, missing keys).
     *
     * @return array{client_email: string, private_key: string, project_id: string}|null
     */
    private function credentials(): ?array
    {
        $path = config('asr.push.fcm.credentials');

        if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json)) {
            return null;
        }

        $configuredProject = config('asr.push.fcm.project_id');
        $projectId = is_string($configuredProject) && $configuredProject !== '' ? $configuredProject : ($json['project_id'] ?? null);
        $clientEmail = $json['client_email'] ?? null;
        $privateKey = $json['private_key'] ?? null;

        foreach ([$projectId, $clientEmail, $privateKey] as $value) {
            if (! is_string($value) || $value === '') {
                return null;
            }
        }

        /** @var string $projectId */
        /** @var string $clientEmail */
        /** @var string $privateKey */
        return ['client_email' => $clientEmail, 'private_key' => $privateKey, 'project_id' => $projectId];
    }
}
