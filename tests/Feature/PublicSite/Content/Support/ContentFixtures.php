<?php

namespace Tests\Feature\PublicSite\Content\Support;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\User;
use App\Support\PublicSite\Sections\SectionContext;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Shared fixtures of the content library tests (T3): signed-in roles, sections and contexts, and a JPEG carrying GPS
 * EXIF metadata. A class rather than global Pest functions, so names never collide with other tracks' helpers.
 */
final class ContentFixtures
{
    /**
     * A national administrator with two-factor authentication (required by the admin panel), signed in.
     */
    public static function signInAdmin(): User
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        test()->actingAs($admin);
        Filament::setCurrentPanel('admin');

        return $admin;
    }

    public static function signIn(User $user): User
    {
        test()->actingAs($user);
        Filament::setCurrentPanel('admin');

        return $user;
    }

    /**
     * A section of the given type on a page (created when missing), with options.
     *
     * @param  array<string, mixed>|null  $options
     * @param  array<string, mixed>  $attributes
     */
    public static function section(SectionType $type, ?array $options = null, PublicPageKey $page = PublicPageKey::Home, array $attributes = []): PageSection
    {
        $pageId = PublicPage::query()->where('key', $page->value)->value('id')
            ?? PublicPage::factory()->forKey($page)->create()->getKey();

        return PageSection::factory()->forType($type)->create([
            'public_page_id' => $pageId,
            'anchor' => $type->defaultAnchor().'-'.Str::lower(Str::random(8)),
            'options' => $options,
            ...$attributes,
        ]);
    }

    public static function context(PublicPageKey $page = PublicPageKey::Home, Locale $locale = Locale::Ar, bool $preview = false): SectionContext
    {
        app()->setLocale($locale->value);

        return new SectionContext($page, $locale, 'a', $preview);
    }

    /**
     * Production-like rendering: placeholders stripped, no showcase.
     */
    public static function productionMode(): void
    {
        config([
            'asr.public_site.placeholder_environments' => [],
            'asr.public_site.showcase_environments' => [],
        ]);
    }

    /**
     * Showcase rendering, as in the `local` and `demo` environments.
     */
    public static function showcaseMode(): void
    {
        config(['asr.public_site.showcase_environments' => [app()->environment()]]);
    }

    /**
     * State paths of a type form's fields (children of layout components included).
     *
     * @param  array<Component|Field>  $components
     * @return list<string>
     */
    public static function formPaths(array $components): array
    {
        $paths = [];

        foreach ($components as $component) {
            if ($component instanceof Field) {
                $paths[] = $component->getName();

                continue;
            }

            $children = $component->getDefaultChildComponents();
            $paths = [...$paths, ...self::formPaths(is_array($children) ? $children : [])];
        }

        return $paths;
    }

    /**
     * A real JPEG whose EXIF block holds a GPS position (GPSLatitudeRef N, GPSLatitude 32° 29′ 0″).
     */
    public static function jpegWithGps(string $name = 'gps.jpg', int $width = 1200, int $height = 800): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 14, 124, 134));

        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();

        $tiff = 'II'.pack('v', 42).pack('V', 8)
            // IFD0: one entry, the pointer to the GPS IFD (offset 26).
            .pack('v', 1).pack('vvVV', 0x8825, 4, 1, 26).pack('V', 0)
            // GPS IFD: latitude reference (inline "N") and latitude (3 rationals at offset 56).
            .pack('v', 2)
            .pack('vvV', 0x0001, 2, 2).'N'."\0\0\0"
            .pack('vvVV', 0x0002, 5, 3, 56)
            .pack('V', 0)
            .pack('VVVVVV', 32, 1, 29, 1, 0, 1);

        $payload = "Exif\0\0".$tiff;
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        return UploadedFile::fake()->createWithContent($name, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));
    }

    /**
     * Whether a stored file carries EXIF GPS metadata (JPEG/TIFF through exif_read_data; any format: the raw marker).
     */
    public static function hasGpsMetadata(string $absolutePath): bool
    {
        $exif = @exif_read_data($absolutePath);

        if (is_array($exif)) {
            foreach (array_keys($exif) as $key) {
                if (str_starts_with((string) $key, 'GPS')) {
                    return true;
                }
            }
        }

        $bytes = (string) file_get_contents($absolutePath);

        return str_contains($bytes, "Exif\0\0") || str_contains($bytes, 'EXIF');
    }
}
