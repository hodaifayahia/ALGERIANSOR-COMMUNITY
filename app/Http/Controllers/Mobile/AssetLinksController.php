<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * `GET /.well-known/assetlinks.json` (Phase 10 contract §6.3): Android App Links statement for the app package.
 *
 * Fingerprints come from `asr.mobile.sha256_fingerprints`, normalised to upper case; anything that is not a
 * colon-separated SHA-256 is dropped. Without a valid fingerprint the statement is an empty list.
 */
class AssetLinksController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $fingerprints = collect((array) config('asr.mobile.sha256_fingerprints', []))
            ->filter(fn (mixed $value): bool => is_string($value))
            ->map(fn (string $value): string => strtoupper(trim($value)))
            ->filter(fn (string $value): bool => preg_match('/^(?:[0-9A-F]{2}:){31}[0-9A-F]{2}$/', $value) === 1)
            ->unique()
            ->values()
            ->all();

        if ($fingerprints === []) {
            return response()->json([]);
        }

        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => (string) config('asr.mobile.app_id'),
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]]);
    }
}
