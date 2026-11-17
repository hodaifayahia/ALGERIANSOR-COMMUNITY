<?php

namespace App\Filament\Admin\Resources\AppReleases\Support;

use App\Models\AppRelease;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use ZipArchive;

/**
 * Checks on uploaded APK files (contract §2.2). finfo reports an APK as a ZIP or Java archive, so the MIME type
 * alone proves nothing: the archive must open with ZipArchive and contain `AndroidManifest.xml` and `classes.dex`.
 */
final class ApkArchive
{
    /**
     * @var list<string>
     */
    public const array REQUIRED_ENTRIES = ['AndroidManifest.xml', 'classes.dex'];

    public static function isApk(string $path): bool
    {
        if (! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            foreach (self::REQUIRED_ENTRIES as $entry) {
                if ($zip->locateName($entry) === false) {
                    return false;
                }
            }

            return true;
        } finally {
            $zip->close();
        }
    }

    /**
     * Stores the size and SHA-256 checksum of the release's APK (both null when it has none).
     */
    public static function syncFileFacts(AppRelease $release): void
    {
        $media = $release->getFirstMedia(AppRelease::APK_COLLECTION);
        $path = $media instanceof Media ? $media->getPath() : null;
        $exists = $path !== null && is_file($path);

        $release->forceFill([
            'size_bytes' => $exists ? (int) filesize($path) : null,
            'sha256' => $exists ? (hash_file('sha256', $path) ?: null) : null,
        ]);

        if ($release->isDirty(['size_bytes', 'sha256'])) {
            $release->save();
        }
    }
}
