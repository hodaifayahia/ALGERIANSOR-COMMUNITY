<?php

namespace App\Support\PublicSite\Seo;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Models\PublicPage;

/**
 * Builds the head metadata of public pages (contract §2.4, §5). Implementations compute inside runUnrestricted
 * (rule R1) and emit the current locale's meta only.
 */
interface SeoBuilder
{
    /**
     * @param  list<array<string, mixed>>  $sections  the built sections of the page (PublicPageBuilder output)
     */
    public function forPage(PublicPage $page, array $sections, Locale $locale): SeoData;

    public function forLegal(LegalPageKey $key, Locale $locale): SeoData;

    /**
     * Metadata of a noindex utility page (fact sheet, newsletter status, preview).
     */
    public function forUtility(string $title, string $routeName, Locale $locale): SeoData;
}
