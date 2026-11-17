<?php

namespace App\Http\Middleware;

use App\Support\PublicSite\LocalizedRoutes;
use App\Support\PublicSite\PublicSiteMode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * `X-Robots-Tag: noindex, nofollow` on every response except the indexable public pages (contract §4.2):
 * a successful localized builder or legal page (route default `asr_indexable`), when search engines may index this
 * environment (PublicSiteMode::indexable()) and, for builder pages, the page's own `is_indexable` switch (request
 * attribute set by PublicPageController). Runs in the web group and in every Filament panel.
 */
class AddRobotsTag
{
    public const string HEADER = 'X-Robots-Tag';

    public const string NOINDEX = 'noindex, nofollow';

    public const string INDEXABLE_DEFAULT = 'asr_indexable';

    public const string PAGE_ATTRIBUTE = 'asr.page_indexable';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->isIndexable($request, $response)) {
            $response->headers->set(self::HEADER, self::NOINDEX);
        }

        return $response;
    }

    protected function isIndexable(Request $request, Response $response): bool
    {
        $route = $request->route();

        if (! $route instanceof Route || ! LocalizedRoutes::isPublicRoute($route)) {
            return false;
        }

        if (($route->defaults[self::INDEXABLE_DEFAULT] ?? false) !== true || ! $response->isSuccessful()) {
            return false;
        }

        if ($request->attributes->get(self::PAGE_ATTRIBUTE) === false) {
            return false;
        }

        return PublicSiteMode::indexable();
    }
}
