<?php

namespace Database\Factories;

use App\Enums\AppReleaseStatus;
use App\Models\AppRelease;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;
use ZipArchive;

/**
 * Default state: a draft release without APK. Fake the `local` disk before using withApk().
 *
 * @extends Factory<AppRelease>
 */
class AppReleaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->numberBetween(1, 999_999);

        return [
            'version_name' => '1.'.intdiv($code, 1000).'.'.($code % 1000),
            'version_code' => $code,
            'min_android' => '8.0',
            'size_bytes' => null,
            'sha256' => null,
            'changelog' => [
                'ar' => 'تحسينات وإصلاحات.',
                'fr' => 'Améliorations et corrections.',
                'en' => 'Improvements and fixes.',
            ],
            'status' => AppReleaseStatus::Draft,
            'published_at' => null,
            'download_count' => 0,
            'created_by' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AppReleaseStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AppReleaseStatus::Withdrawn,
        ]);
    }

    /**
     * Attaches a minimal APK-shaped archive (AndroidManifest.xml + classes.dex) and stores its size and checksum.
     */
    public function withApk(): static
    {
        return $this->afterCreating(function (AppRelease $release): void {
            $path = static::makeFakeApk();
            $size = (int) filesize($path);
            $sha256 = (string) hash_file('sha256', $path);

            $release->addMedia($path)
                ->usingFileName('asr-'.$release->version_name.'.apk')
                ->toMediaCollection(AppRelease::APK_COLLECTION);

            $release->forceFill(['size_bytes' => $size, 'sha256' => $sha256])->saveQuietly();
        });
    }

    /**
     * A temporary file holding a ZIP with the two entries every APK contains.
     */
    public static function makeFakeApk(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'asr-apk-');

        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file for the fake APK.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot write the fake APK archive.');
        }

        $zip->addFromString('AndroidManifest.xml', '<manifest package="dz.asr.app"/>');
        $zip->addFromString('classes.dex', "dex\n035\0".str_repeat("\0", 64));
        $zip->close();

        return $path;
    }
}
