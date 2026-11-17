<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicPageKey;
use App\Models\AppRelease;
use App\Models\PageSection;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\AppQrCode;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * The Android app showcase (contract §3.2 `app_showcase`): screens in phone mockups, the advantages, and either the
 * current release (version, size, date, APK download, QR code; source `live`) or the pre-release block ("coming
 * soon", source `static`) until an APK release is published (§0.1.4).
 *
 * The QR code is our own SVG (`AppQrCode`, bacon-qr-code) sent as a `data:` URI for an `<img>`, so no markup is
 * injected with v-html.
 */
final class AppShowcasePresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{status: 'available'|'prerelease', screens: list<array{key: string, label: string|null, image: array<string, mixed>}>, advantages_heading: string|null, advantages: list<array{key: string, icon: string, title: string, text: string|null, text_lang?: string}>, release: array{version: string, size_bytes: int|null, released_at: string|null, min_android: string, download_url: string, qr: string|null}|null, play_store_url: string|null, install_href: string|null, prerelease: array{badge: string|null, heading: string|null, text: string|null, cta: string|null, cta_href: string|null}|null}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $release = AppRelease::current();
        $advantages = $this->advantages($section, $context);
        $screens = $this->screens($section, $context);

        $data = [
            'status' => $release !== null ? 'available' : 'prerelease',
            'screens' => $screens,
            'advantages_heading' => $context->text($section->contentValue('advantages_heading')),
            'advantages' => $advantages,
            'release' => $release !== null ? $this->release($release) : null,
            'play_store_url' => $this->playStoreUrl(),
            'install_href' => $context->page === PublicPageKey::App ? '#install-guide' : $context->href('/app#install-guide'),
            'prerelease' => $release === null ? $this->prerelease($section, $context) : null,
        ];

        if ($release !== null) {
            return SectionPayload::live($data);
        }

        return $screens === [] && $advantages === [] && $data['prerelease'] === null ? null : SectionPayload::static($data);
    }

    /**
     * @return array{version: string, size_bytes: int|null, released_at: string|null, min_android: string, download_url: string, qr: string|null}
     */
    private function release(AppRelease $release): array
    {
        $public = $release->toPublicArray();
        $svg = AppQrCode::svg($public['download_url']);

        return [
            'version' => $public['version'],
            'size_bytes' => $public['size_bytes'],
            'released_at' => $public['released_at'],
            'min_android' => $public['min_android'],
            'download_url' => $public['download_url'],
            'qr' => preg_match('/<(path|rect|polygon)\b/i', $svg) === 1 ? 'data:image/svg+xml;base64,'.base64_encode($svg) : null,
        ];
    }

    /**
     * @return list<array{key: string, label: string|null, image: array<string, mixed>}>
     */
    private function screens(PageSection $section, SectionContext $context): array
    {
        $screens = [];

        foreach ((array) $section->contentValue('screens', []) as $screen) {
            $key = is_array($screen) && is_string($screen['key'] ?? null) ? $screen['key'] : null;

            if ($key === null || ! SiteImageCatalog::has("app.screen.{$key}")) {
                continue;
            }

            $screens[] = [
                'key' => $key,
                'label' => $context->text($screen['label'] ?? null),
                'image' => $context->image("app.screen.{$key}"),
            ];
        }

        return $screens;
    }

    /**
     * @return list<array{key: string, icon: string, title: string, text: string|null, text_lang?: string}>
     */
    private function advantages(PageSection $section, SectionContext $context): array
    {
        $advantages = [];

        foreach ((array) $section->contentValue('advantages', []) as $index => $advantage) {
            if (! is_array($advantage)) {
                continue;
            }

            $title = $context->text($advantage['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $text = $context->localized($advantage['text'] ?? null);
            $built = [
                'key' => is_string($advantage['key'] ?? null) ? $advantage['key'] : 'advantage_'.$index,
                'icon' => is_string($advantage['icon'] ?? null) && $advantage['icon'] !== '' ? $advantage['icon'] : 'sparkles',
                'title' => $title,
                'text' => $text['text'] ?? null,
            ];

            if (($text['lang'] ?? null) !== null) {
                $built['text_lang'] = $text['lang'];
            }

            $advantages[] = $built;
        }

        return $advantages;
    }

    /**
     * The "coming soon" block; its call to action leads to the newsletter sign-up of the home page.
     *
     * @return array{badge: string|null, heading: string|null, text: string|null, cta: string|null, cta_href: string|null}|null
     */
    private function prerelease(PageSection $section, SectionContext $context): ?array
    {
        $block = [
            'badge' => $context->text($section->contentValue('prerelease.badge')),
            'heading' => $context->text($section->contentValue('prerelease.heading')),
            'text' => $context->text($section->contentValue('prerelease.text')),
            'cta' => $context->text($section->contentValue('prerelease.cta')),
            'cta_href' => $context->page === PublicPageKey::Home ? '#news-social' : $context->href('/#news-social'),
        ];

        return $block['heading'] === null && $block['text'] === null ? null : $block;
    }

    /**
     * The Google Play link (validated on save: http(s) on play.google.com), or null.
     */
    private function playStoreUrl(): ?string
    {
        $url = PublicSiteSettings::valueOrDefault('play_store_url');

        if (! is_string($url) || $url === '') {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return SafeUrl::from($url) !== null && $host === 'play.google.com' ? $url : null;
    }
}
