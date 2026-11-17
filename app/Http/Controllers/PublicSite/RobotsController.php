<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\PublicSite\PublicSiteMode;
use Illuminate\Http\Response;

/**
 * `GET /robots.txt` (`robots`; contract §5.5). Indexable mode: everything is allowed except the panels, the preview,
 * the tracking endpoint and the account/authentication pages, then the sitemap. Rules match by prefix (`$` anchors the
 * end), so the panels are listed as `/admin/` and `/admin$`: `/partners/apply` and a future `/partners` directory stay
 * crawlable while `/partner` (the partner panel) is not; tracking lives at `/_t`, never `/t` (which would block
 * `/terms`). Outside indexable mode every path is disallowed.
 */
class RobotsController extends Controller
{
    /**
     * @var list<string>
     */
    public const array DISALLOWED = [
        '/admin/', '/admin$',
        '/teacher/', '/teacher$',
        '/student/', '/student$',
        '/partner/', '/partner$',
        '/preview/',
        '/_t',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/two-factor-challenge',
        '/email/',
        '/user/',
        '/account',
        '/dashboard',
        '/newsletter/',
        '/locale/',
        '/livewire',
    ];

    public function __invoke(): Response
    {
        return response($this->content(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function content(): string
    {
        if (! PublicSiteMode::indexable()) {
            return "User-agent: *\nDisallow: /\n";
        }

        $lines = ['User-agent: *', 'Allow: /'];

        foreach (self::DISALLOWED as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return implode("\n", $lines)."\n";
    }
}
