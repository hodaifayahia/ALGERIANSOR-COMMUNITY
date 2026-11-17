<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicMetric;
use App\Models\AppRelease;
use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The home page headline (contract §3.2 `hero`, P3-C pinned): the A/B variant chosen by the builder
 * (`SectionContext::$heroVariant`, §7.4), the promise and calls to action, the trust line (the University of Ghardaïa
 * from the primary institution, as text until its logo is uploaded), live counters and the phone mockups.
 *
 * The payload never depends on the visitor (it is cached): both the signed-out and the signed-in call-to-action
 * labels are sent and the component picks one.
 */
final class HeroPresenter implements SectionPresenter
{
    /**
     * App screens a mockup may show (site images `app.screen.<key>`).
     *
     * @var list<string>
     */
    public const array SCREENS = ['feed', 'qr_ticket', 'hours_logging', 'chat', 'badges'];

    /**
     * @var list<string>
     */
    public const array DEFAULT_COUNTERS = ['members', 'verified_hours', 'initiatives_completed', 'partners'];

    /**
     * @var list<string>
     */
    public const array DEFAULT_SCREENS = ['feed', 'qr_ticket', 'hours_logging'];

    /**
     * Null when no headline survives the placeholder rule (the page would have no `h1`).
     *
     * @return SectionPayload|null `data`: array{variant: string, headline: string, explanation: string|null, promise: string|null, primary_cta: string|null, primary_cta_signed_in: string|null, primary_href: string|null, secondary_cta: string|null, secondary_href: string|null, app_status: 'available'|'prerelease', video_label: string|null, poster: array<string, mixed>, video: array{sources: list<array{src: string, type: string}>, captions: string|null}|null, images: list<array<string, mixed>>, screens: list<array{key: string, image: array<string, mixed>}>, counters: list<array{key: string, value: int, label: string}>, counters_source: string|null, university: array{name: string, short_name: string|null, url: string|null, logo: string|null}, company_name: string|null}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $variant = in_array($context->heroVariant, ['a', 'b'], true) ? $context->heroVariant : 'a';
        $variantText = fn (string $field): ?string => $context->text($section->contentValue("variants.{$variant}.{$field}"))
            ?? $context->text($section->contentValue("variants.a.{$field}"));

        $headline = $variantText('headline');

        if ($headline === null) {
            return null;
        }

        $isAvailable = AppRelease::current() !== null;
        [$counters, $countersSource] = $this->counters($section, $context);

        return SectionPayload::static([
            'variant' => $variant,
            'headline' => $headline,
            'explanation' => $variantText('explanation'),
            'promise' => $context->text($section->contentValue('promise')),
            'primary_cta' => $variantText('primary_cta'),
            'primary_cta_signed_in' => $context->text($section->contentValue('primary_cta_signed_in')),
            'primary_href' => $context->href('/register'),
            'secondary_cta' => $context->text($section->contentValue($isAvailable ? 'secondary_cta' : 'secondary_cta_prerelease')),
            'secondary_href' => $context->href('/app'),
            'app_status' => $isAvailable ? 'available' : 'prerelease',
            'video_label' => $context->text($section->contentValue('video_label')),
            'poster' => $this->poster($section, $context),
            'video' => $this->video($section),
            'images' => $this->images($section, $context),
            'screens' => $this->screens($section, $context),
            'counters' => $counters,
            'counters_source' => $countersSource,
            'university' => CompanyProfile::university($context->locale->value),
            'company_name' => $context->text(CompanyProfileSettings::valueOrDefault('company_name')),
        ]);
    }

    /**
     * The uploaded cover image (its public conversions), else the `hero.poster` site image.
     *
     * @return array<string, mixed>
     */
    private function poster(PageSection $section, SectionContext $context): array
    {
        $media = $section->getFirstMedia('poster');

        if ($media instanceof Media) {
            $image = ImageSource::fromMedia($media, '');

            if ($image->src !== null) {
                return $image->toArray();
            }
        }

        return $context->image('hero.poster', '');
    }

    /**
     * The background video (public file) and its captions, or null.
     *
     * @return array{sources: list<array{src: string, type: string}>, captions: string|null}|null
     */
    private function video(PageSection $section): ?array
    {
        $media = $section->getFirstMedia('video');

        if (! $media instanceof Media) {
            return null;
        }

        $captions = $section->getFirstMedia('captions');

        return [
            'sources' => [['src' => $media->getUrl(), 'type' => (string) $media->mime_type]],
            'captions' => $captions instanceof Media ? $captions->getUrl() : null,
        ];
    }

    /**
     * Field photos uploaded on the section (public conversions only), described by `content.images_alt`.
     *
     * @return list<array<string, mixed>>
     */
    private function images(PageSection $section, SectionContext $context): array
    {
        $alt = $context->text($section->contentValue('images_alt')) ?? '';
        $images = [];

        foreach ($section->getMedia('images') as $media) {
            $image = ImageSource::fromMedia($media, $alt);

            if ($image->src !== null) {
                $images[] = $image->toArray();
            }
        }

        return $images;
    }

    /**
     * @return list<array{key: string, image: array<string, mixed>}>
     */
    private function screens(PageSection $section, SectionContext $context): array
    {
        $keys = $section->option('mockup_screens', self::DEFAULT_SCREENS);
        $screens = [];

        foreach (is_array($keys) ? $keys : [] as $key) {
            if (is_string($key) && in_array($key, self::SCREENS, true) && SiteImageCatalog::has("app.screen.{$key}")) {
                $screens[] = ['key' => $key, 'image' => $context->image("app.screen.{$key}")];
            }
        }

        return array_slice($screens, 0, 3);
    }

    /**
     * Counters shown under the headline: metrics with a public value (contract §3.4 rule 5). Showcase numbers are
     * flagged (`counters_source` = showcase) so the component badges them.
     *
     * @return array{0: list<array{key: string, value: int, label: string}>, 1: string|null}
     */
    private function counters(PageSection $section, SectionContext $context): array
    {
        if (! (bool) $section->option('show_counters', true)) {
            return [[], null];
        }

        $keys = $section->option('counter_metrics', self::DEFAULT_COUNTERS);
        $snapshot = $context->stats();
        $labels = $snapshot->toArray($context->locale->value)['metrics'];
        $minimum = (int) config('asr.public_site.min_public_metric', 1);
        $counters = [];
        $sources = [];

        foreach (is_array($keys) ? $keys : [] as $key) {
            $metric = is_string($key) ? PublicMetric::tryFrom($key) : null;

            if ($metric === null) {
                continue;
            }

            $value = $snapshot->metric($metric);
            $source = $snapshot->metricSource($metric);

            if ($value === null || $value < $minimum || $source === StatsSnapshot::UNAVAILABLE) {
                continue;
            }

            $counters[] = ['key' => $metric->value, 'value' => $value, 'label' => $labels[$metric->value]['label']];
            $sources[] = $source;
        }

        $counters = array_slice($counters, 0, 4);
        $sources = array_slice($sources, 0, 4);

        if ($counters === []) {
            return [[], null];
        }

        return [$counters, in_array(StatsSnapshot::SHOWCASE, $sources, true) ? StatsSnapshot::SHOWCASE : StatsSnapshot::LIVE];
    }
}
