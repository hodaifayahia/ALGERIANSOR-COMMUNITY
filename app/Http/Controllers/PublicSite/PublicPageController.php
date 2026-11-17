<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AddRobotsTag;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\Tracking\HeroVariantResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every section-builder page of the public site (`home`, `about`, `app`, `for-*`, `impact`, `media-kit`, `contact`
 * and their `fr.`/`en.` copies; contract §4.1, §4.5). The page key is the route default `page`; the hero variant is
 * resolved for the home page only.
 */
class PublicPageController extends Controller
{
    public function __invoke(Request $request, PublicPageBuilder $builder, HeroVariantResolver $variants): Response
    {
        $key = PublicPageKey::from((string) $request->route('page'));
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();
        $variant = $key === PublicPageKey::Home ? $variants->resolve($request) : 'a';

        $request->attributes->set(AddRobotsTag::PAGE_ATTRIBUTE, $builder->isIndexable($key));

        return Inertia::render('public/Page', [
            ...$builder->build($key, $locale, $variant),
            'preview' => null,
        ]);
    }
}
