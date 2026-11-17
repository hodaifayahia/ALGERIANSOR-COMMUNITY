<?php

namespace Tests\Feature\Integration\PublicSite\Support;

use App\Enums\ContactCategory;
use App\Filament\Admin\Pages\ConversionFunnel;
use App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings;
use App\Filament\Admin\Pages\Settings\ManagePublicSiteSettings;
use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Admin\Resources\FaqItems\FaqItemResource;
use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use App\Filament\Admin\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Filament\Admin\Resources\SiteImages\SiteImageResource;
use App\Filament\Admin\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Admin\Resources\Testimonials\TestimonialResource;
use App\Models\PublicPage;
use App\Models\SiteImage;
use Closure;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Testing\TestResponse;

/**
 * Shared helpers of the Phase 3 integration journeys (contract §13.1, Integrator). A class rather than global Pest
 * functions, so names never collide with the tracks' helpers loaded in the same process.
 */
final class PublicSiteJourney
{
    /**
     * Every public page of the section builder and the legal pages, in Arabic (contract §0.1, §17.9).
     *
     * @var list<string>
     */
    public const array PUBLIC_PATHS = [
        '/',
        '/about',
        '/app',
        '/for-students',
        '/for-teachers',
        '/for-partners',
        '/impact',
        '/media-kit',
        '/contact',
        '/privacy',
        '/terms',
        '/cookies',
    ];

    public static function seedSite(): void
    {
        test()->seed(PublicSiteSeeder::class);
    }

    /**
     * Production rendering: placeholders stripped, no showcase (contract P3-D, P3-E).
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
     * The `sections` prop of an Inertia page response (empty for legal pages, which have none).
     *
     * @return list<array<string, mixed>>
     */
    public static function sections(TestResponse $response): array
    {
        $page = $response->viewData('page');

        return is_array($page) ? array_values($page['props']['sections'] ?? []) : [];
    }

    /**
     * The section types of a page response, in order.
     *
     * @return list<string>
     */
    public static function types(TestResponse $response): array
    {
        return array_map(fn (array $section): string => (string) $section['type'], self::sections($response));
    }

    /**
     * One section of a page response by type.
     *
     * @return array<string, mixed>|null
     */
    public static function section(TestResponse $response, string $type): ?array
    {
        foreach (self::sections($response) as $section) {
            if ($section['type'] === $type) {
                return $section;
            }
        }

        return null;
    }

    /**
     * A complete, valid contact submission (fictional sender).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function contactPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Salima Testeuse',
            'email' => 'salima.test@example.com',
            'phone' => '',
            'organization' => '',
            'category' => ContactCategory::Partnership->value,
            'subject' => 'Une question sur le programme',
            'message' => 'Bonjour, je voudrais en savoir plus sur le programme et ses ateliers.',
            'consent' => true,
            'hp_field' => '',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function newsletterPayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'abonne.test@example.com',
            'locale' => 'fr',
            'consent' => true,
            'source' => 'footer',
            'hp_field' => '',
        ], $overrides);
    }

    /**
     * Every permission Phase 3 added (contract §9.5): the website, engagement and reports groups plus the two
     * settings pages of the Website navigation group.
     *
     * @return list<string>
     */
    public static function phaseThreePermissions(): array
    {
        $groups = (array) config('asr-permissions.groups');

        return array_values(array_merge(
            $groups['website'],
            $groups['engagement'],
            // The Phase 9 insights and Reports permissions joined the `reports` group later (institution-scoped).
            array_diff($groups['reports'], ['View:Insights', 'View:Reports']),
            ['View:ManageCompanyProfileSettings', 'View:ManagePublicSiteSettings'],
        ));
    }

    /**
     * Every Phase 3 admin surface (resources, pages), as URL builders run once the site is seeded.
     *
     * @return array<string, array{0: Closure(): string}>
     */
    public static function adminSurfaces(): array
    {
        return [
            'public pages' => [fn (): string => PublicPageResource::getUrl('index')],
            'section builder' => [fn (): string => PublicPageResource::getUrl('edit', ['record' => PublicPage::query()->where('key', 'home')->firstOrFail()])],
            'page preview' => [fn (): string => PublicPageResource::getUrl('preview', ['record' => PublicPage::query()->where('key', 'home')->firstOrFail()])],
            'site images' => [fn (): string => SiteImageResource::getUrl('index')],
            'site image edit' => [fn (): string => SiteImageResource::getUrl('edit', ['record' => SiteImage::query()->firstOrFail()])],
            'faq' => [fn (): string => FaqItemResource::getUrl('index')],
            'testimonials' => [fn (): string => TestimonialResource::getUrl('index')],
            'team' => [fn (): string => TeamMemberResource::getUrl('index')],
            'media mentions' => [fn (): string => MediaMentionResource::getUrl('index')],
            'app releases' => [fn (): string => AppReleaseResource::getUrl('index')],
            'contact messages' => [fn (): string => ContactMessageResource::getUrl('index')],
            'newsletter subscribers' => [fn (): string => NewsletterSubscriberResource::getUrl('index')],
            'company profile' => [fn (): string => ManageCompanyProfileSettings::getUrl()],
            'public site settings' => [fn (): string => ManagePublicSiteSettings::getUrl()],
            'conversion funnel' => [fn (): string => ConversionFunnel::getUrl()],
        ];
    }
}
