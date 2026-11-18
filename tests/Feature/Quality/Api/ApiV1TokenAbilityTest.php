<?php

use App\Models\User;
use App\Support\Api\ApiTokenIssuer;

use function Pest\Laravel\getJson;

/*
 * Every authenticated API v1 route requires the token ability the API issues (`mobile`, ApiTokenIssuer::ABILITY;
 * bug QA-005): a Sanctum token created for anything else is refused with 403.
 */

it('accepts tokens with the mobile ability', function (): void {
    $user = User::factory()->student()->create();
    $token = $user->createToken('Pixel 8', [ApiTokenIssuer::ABILITY])->plainTextToken;

    getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertOk();
});

it('refuses tokens without the mobile ability on every authenticated route', function (string $method, string $uri): void {
    $user = User::factory()->student()->create();
    $token = $user->createToken('integration', ['reports:read'])->plainTextToken;

    $this->json($method, $uri, [], ['Authorization' => 'Bearer '.$token])->assertForbidden();
})->with([
    'me' => ['GET', '/api/v1/me'],
    'notifications' => ['GET', '/api/v1/notifications'],
    'register a device' => ['POST', '/api/v1/devices'],
    'sign out' => ['DELETE', '/api/v1/tokens/current'],
]);
