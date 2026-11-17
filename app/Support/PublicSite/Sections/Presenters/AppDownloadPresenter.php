<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Models\PageSection;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\AppQrCode;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `app_download` (/app): the APK download card (contract §3.2, §17.4). With a current release (published, with an APK)
 * the payload is live: version, size, date, minimum Android version, SHA-256 checksum, the download URL and a QR code
 * of it (an SVG data URI, rendered as an `<img>`, never as HTML). Without one, a static "coming soon" payload: the
 * app sections always tell visitors where the app stands.
 *
 * Payload `data`: array{status: 'available'|'prerelease', release: array{version: string, version_code: int,
 * size_bytes: int|null, sha256: string|null, released_at: string|null, min_android: string, download_url: string}|null,
 * qr_code: string|null, play_store_url: string|null, install_guide_anchor: string|null}
 */
class AppDownloadPresenter implements SectionPresenter
{
    public const string PLAY_STORE_HOST = 'play.google.com';

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $release = AppRelease::current();
        $installGuide = PageSection::query()
            ->where('public_page_id', $section->public_page_id)
            ->where('type', SectionType::InstallGuide->value)
            ->where('is_visible', true)
            ->value('anchor');

        $data = [
            'status' => $release !== null ? 'available' : 'prerelease',
            'release' => null,
            'qr_code' => null,
            'play_store_url' => self::playStoreUrl(),
            'install_guide_anchor' => is_string($installGuide) ? $installGuide : null,
        ];

        if ($release === null) {
            return SectionPayload::static($data);
        }

        $public = $release->toPublicArray();
        unset($public['changelog']);

        $data['release'] = $public;
        $data['qr_code'] = 'data:image/svg+xml;base64,'.base64_encode(AppQrCode::svg($public['download_url'], 200));

        return SectionPayload::live($data);
    }

    /**
     * The Google Play listing once published (PublicSiteSettings, host play.google.com), else null.
     */
    public static function playStoreUrl(): ?string
    {
        $value = PublicSiteSettings::valueOrDefault('play_store_url');

        if (! is_string($value) || Placeholder::contains($value)) {
            return null;
        }

        $url = SafeUrl::from(trim($value));

        if ($url === null || preg_match('#^https://#i', $url) !== 1) {
            return null;
        }

        return strtolower((string) parse_url($url, PHP_URL_HOST)) === self::PLAY_STORE_HOST ? $url : null;
    }
}
