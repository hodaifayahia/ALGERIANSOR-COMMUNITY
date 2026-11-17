<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Models\PublicPage;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use Illuminate\Http\RedirectResponse;

/**
 * `GET /og/{locale}/{page}.png` (`og.image`, throttle:og for unknown keys only; contract §5.4).
 *
 * A known page × locale redirects (302) to its image: the page's uploaded OG image, else the generated file (rendered
 * now on a cache miss), else the default image when rendering is unavailable. Unknown keys answer 404. SeoData points
 * at the generated file directly once it exists, so crawlers rarely reach this route.
 */
class OgImageController extends Controller
{
    public function __invoke(string $locale, string $page, OgImageRenderer $renderer, PageSeoBuilder $seo): RedirectResponse
    {
        $localeCase = Locale::tryFrom($locale) ?? abort(404);
        $publicKey = PublicPageKey::tryFrom($page);
        $legalKey = $publicKey === null ? LegalPageKey::tryFrom($page) : null;

        if ($publicKey === null && $legalKey === null) {
            abort(404);
        }

        $url = CurrentInstitution::instance()->runUnrestricted(function () use ($localeCase, $publicKey, $legalKey, $page, $renderer, $seo): string {
            $siteName = $seo->siteName($localeCase);

            if ($publicKey !== null) {
                $record = PublicPage::query()->where('key', $publicKey->value)->first();
                $media = $record?->getFirstMedia(PublicPage::OG_IMAGE_COLLECTION);

                if ($media !== null && $media->hasGeneratedConversion('og')) {
                    return $media->getUrl('og');
                }

                $title = $record === null ? $seo->titleFor($publicKey, $localeCase) : $seo->pageTitle($record, $localeCase);
            } else {
                $title = $seo->legalTitle($legalKey ?? LegalPageKey::Privacy, $localeCase);
            }

            return $renderer->cachedUrl($page, $localeCase, $title, $siteName)
                ?? $renderer->render($page, $localeCase, $title, $siteName)
                ?? $renderer->defaultImageUrl();
        });

        return redirect()->to($url);
    }
}
