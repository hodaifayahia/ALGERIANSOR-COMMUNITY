<?php

use function Pest\Laravel\postJson;

/*
 * API v1 messages follow the request locale (docs/api.md, bug QA-004): `Accept-Language` among ar / fr / en, Arabic
 * by default and for unsupported languages.
 */

it('answers in the language of the Accept-Language header', function (string $header, string $locale): void {
    // Always sent: Symfony's test requests otherwise add `Accept-Language: en-us` by themselves.
    $headers = ['Accept-Language' => $header];

    $response = postJson('/api/v1/tokens', ['email' => 'nobody@example.org', 'password' => 'nope', 'device_name' => 'x'], $headers)
        ->assertUnprocessable();

    expect($response->json('errors.email.0'))->toBe(trans('auth.failed', [], $locale))
        ->and($response->json('message'))->toBe(trans('auth.failed', [], $locale));
})->with([
    'French' => ['fr-FR,fr;q=0.9', 'fr'],
    'English' => ['en', 'en'],
    'Arabic' => ['ar-DZ', 'ar'],
    'empty header: Arabic' => ['', 'ar'],
    'unsupported language: Arabic' => ['de-DE', 'ar'],
]);

it('localises framework validation messages too', function (): void {
    $french = postJson('/api/v1/tokens', [], ['Accept-Language' => 'fr'])->assertUnprocessable();
    $english = postJson('/api/v1/tokens', [], ['Accept-Language' => 'en'])->assertUnprocessable();

    expect($french->json('errors.email.0'))->not->toBe($english->json('errors.email.0'))
        ->and($english->json('errors.email.0'))->toBe(trans('validation.required', ['attribute' => trans('validation.attributes.email', [], 'en')], 'en'));
});
