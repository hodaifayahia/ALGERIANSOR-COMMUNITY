<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\ConversionEventType;
use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * `GET /app/download` (`app.download`, throttle:downloads; contract §4.1, §8.5): streams the current APK (published,
 * highest version code, with a file) from the private disk with the Android package content type. Range requests are
 * served (download managers resume), but a download is counted — `download_count` incremented with one query (no
 * model events, no activity entry) and an `apk_download` conversion recorded — only for a GET without a `Range` header
 * or with `Range: bytes=0-`, so a resumed download is counted once. 404 while no release is published.
 */
class AppDownloadController extends Controller
{
    public const string CONTENT_TYPE = 'application/vnd.android.package-archive';

    public function __invoke(Request $request, ConversionRecorder $recorder): BinaryFileResponse
    {
        [$release, $media] = CurrentInstitution::instance()->runUnrestricted(function (): array {
            $release = AppRelease::current();

            return [$release, $release?->getFirstMedia(AppRelease::APK_COLLECTION)];
        });

        abort_unless($release instanceof AppRelease && $media instanceof Media && is_file($media->getPath()), 404);

        if (self::countsAsDownload($request)) {
            AppRelease::query()->whereKey($release->getKey())->increment('download_count');
            $recorder->record(ConversionEventType::ApkDownload, $request, ['page' => 'app']);
        }

        $filename = 'asr-'.Str::slug($release->version_name, '.').'.apk';

        return response()->download($media->getPath(), $filename, [
            'Content-Type' => self::CONTENT_TYPE,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-transform',
        ]);
    }

    /**
     * A first or complete download: GET without Range, or a range starting at byte 0 with no end.
     */
    public static function countsAsDownload(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        $range = $request->headers->get('Range');

        return $range === null || preg_match('/^\s*bytes\s*=\s*0\s*-\s*$/i', $range) === 1;
    }
}
