<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\AppReleaseStatus;
use App\Models\AppRelease;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `app_releases` (/app): the version history of published releases, newest first (option `limit`, default 10, max 50):
 * version, date, size, minimum Android version, SHA-256 and the changelog (limited Markdown through SafeMarkdown).
 * Only the current release links to the download. Empty (hidden by default) until a release is published.
 *
 * Payload `data`: array{releases: list<array{version: string, version_code: int, released_at: string|null,
 * size_bytes: int|null, sha256: string|null, min_android: string, changelog_html: string|null, is_current: bool}>,
 * download_url: string|null}
 */
class AppReleasesPresenter implements SectionPresenter
{
    public const int DEFAULT_LIMIT = 10;

    public const int MAX_LIMIT = 50;

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $limit = (int) $section->option('limit', self::DEFAULT_LIMIT);
        $limit = $limit > 0 ? min($limit, self::MAX_LIMIT) : self::DEFAULT_LIMIT;
        $current = AppRelease::current();

        $releases = AppRelease::query()
            ->where('status', AppReleaseStatus::Published->value)
            ->orderByDesc('version_code')
            ->limit($limit)
            ->get()
            ->map(fn (AppRelease $release): array => [
                'version' => $release->version_name,
                'version_code' => $release->version_code,
                'released_at' => $release->published_at?->toIso8601String(),
                'size_bytes' => $release->size_bytes,
                'sha256' => $release->sha256,
                'min_android' => $release->min_android,
                'changelog_html' => $context->markdown($release->getTranslations('changelog')),
                'is_current' => $current !== null && $current->is($release),
            ])
            ->values()
            ->all();

        if ($releases === []) {
            return SectionPayload::empty();
        }

        return SectionPayload::live([
            'releases' => $releases,
            'download_url' => $current?->toPublicArray()['download_url'],
        ]);
    }
}
