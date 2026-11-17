<?php

use function Pest\Laravel\getJson;
use function Pest\Laravel\withHeaders;

/*
 * Android App Links statement (Phase 10 contract §6.3, §14 p10-server): `GET /.well-known/assetlinks.json`.
 */

const ASSET_LINKS_TEST_FINGERPRINT = '14:6D:E9:83:C5:73:06:50:D8:EE:B9:95:2F:34:FC:64:16:A0:83:42:E6:1D:BE:A8:8A:04:96:B2:3F:CF:44:E5';

it('publishes the statement for the configured package and valid fingerprints only', function (): void {
    config([
        'asr.mobile.app_id' => 'dz.example.asr',
        'asr.mobile.sha256_fingerprints' => [strtolower(ASSET_LINKS_TEST_FINGERPRINT), 'not-a-fingerprint', 'AB:CD', ASSET_LINKS_TEST_FINGERPRINT],
    ]);

    getJson('/.well-known/assetlinks.json')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJson([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => 'dz.example.asr',
                'sha256_cert_fingerprints' => [ASSET_LINKS_TEST_FINGERPRINT],
            ],
        ]]);
});

it('publishes an empty list without a valid fingerprint', function (array $fingerprints): void {
    config(['asr.mobile.sha256_fingerprints' => $fingerprints]);

    getJson('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);
})->with([
    'none' => [[]],
    'invalid only' => [['12:34', 'zz']],
]);

it('answers 200 without a locale redirect whatever the language', function (string $language): void {
    config(['asr.mobile.sha256_fingerprints' => [ASSET_LINKS_TEST_FINGERPRINT]]);

    $response = withHeaders(['Accept-Language' => $language])->get('/.well-known/assetlinks.json');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('0.target.sha256_cert_fingerprints.0', ASSET_LINKS_TEST_FINGERPRINT);

    expect($response->headers->getCookies())->toBe([])
        ->and($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=3600');
})->with(['ar', 'fr-FR,fr;q=0.9', 'en-US']);
