<?php

namespace Tests\Feature\PublicSite\Pages\Support;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionRegistry;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Shared helpers of the T4 tests (public pages, company profile, app releases).
 */
final class PagesFixtures
{
    public static function seedSite(): void
    {
        test()->seed(PublicSiteSeeder::class);
    }

    /**
     * Fresh `local` and `public` disks in a directory of this test process. Storage::fake() would use the shared
     * storage/framework/testing/disks folder, which other test processes running at the same time wipe.
     */
    public static function fakeDisks(): void
    {
        $files = new Filesystem;

        foreach (['local', 'public'] as $disk) {
            $root = sys_get_temp_dir().'/asr-p3-pages-'.getmypid().'/'.$disk;
            $files->ensureDirectoryExists($root);
            $files->cleanDirectory($root);

            $config = (array) config("filesystems.disks.{$disk}");
            config(["filesystems.disks.{$disk}.root" => $root]);
            Storage::set($disk, Storage::createLocalDriver([...$config, 'root' => $root]));
        }
    }

    public static function page(PublicPageKey $key): PublicPage
    {
        return PublicPage::query()->where('key', $key->value)->firstOrFail();
    }

    public static function section(PublicPageKey $key, SectionType $type): PageSection
    {
        return PageSection::query()
            ->where('public_page_id', self::page($key)->id)
            ->where('type', $type->value)
            ->orderBy('id')
            ->firstOrFail();
    }

    public static function present(PageSection $section, Locale $locale = Locale::Ar, bool $preview = false): ?SectionPayload
    {
        return app(SectionRegistry::class)
            ->presenterFor($section->type)
            ->present($section->fresh() ?? $section, new SectionContext($section->page->key, $locale, 'a', $preview));
    }

    /**
     * Production behaviour of the placeholder rule (placeholders stripped).
     */
    public static function production(): void
    {
        config(['asr.public_site.placeholder_environments' => [], 'asr.public_site.showcase_environments' => []]);
    }

    /**
     * A ZIP archive with the given entries, as bytes.
     *
     * @param  list<string>  $entries
     */
    public static function zip(array $entries = ['AndroidManifest.xml', 'classes.dex']): string
    {
        $path = tempnam(sys_get_temp_dir(), 'apk');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($entries as $entry) {
            $zip->addFromString($entry, 'content of '.$entry);
        }

        $zip->close();
        $bytes = (string) file_get_contents($path);
        unlink($path);

        return $bytes;
    }

    public static function apk(string $name = 'asr.apk'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::zip());
    }

    /**
     * A published release with a real APK file on the private disk.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function publishedRelease(array $attributes = []): AppRelease
    {
        return AppRelease::factory()->published()->withApk()->create($attributes);
    }
}
