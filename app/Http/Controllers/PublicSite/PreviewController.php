<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Models\PublicPage;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\PublicPageBuilder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `GET /preview/{page}` (`public.preview`, signed, signed-in; contract §4.5): the admin preview of a public page in a
 * chosen locale (`?locale=`) and hero variant (`?variant=`), uncached, with hidden sections flagged and admin hints on
 * empty or hidden ones. Requires `update` on the page (PublicPagePolicy); the response is noindex (AddRobotsTag).
 */
class PreviewController extends Controller
{
    public function __invoke(Request $request, string $page, PublicPageBuilder $builder): Response
    {
        $key = PublicPageKey::tryFrom($page) ?? abort(404);

        $record = CurrentInstitution::instance()->runUnrestricted(fn (): PublicPage => PublicPage::for($key));

        Gate::authorize('update', $record);

        $locale = Locale::tryFrom((string) $request->query('locale')) ?? Locale::default();
        $variant = in_array($request->query('variant'), ['a', 'b'], true) ? (string) $request->query('variant') : 'a';

        App::setLocale($locale->value);
        Carbon::setLocale($locale->carbonLocale());

        $build = $builder->build($key, $locale, $variant, preview: true);

        return Inertia::render('public/Page', [
            ...$build,
            'preview' => [
                'variant' => $variant,
                'locale' => $locale->value,
                'hidden_count' => count(array_filter($build['sections'], fn (array $section): bool => ($section['hidden'] ?? false) === true)),
            ],
        ]);
    }
}
