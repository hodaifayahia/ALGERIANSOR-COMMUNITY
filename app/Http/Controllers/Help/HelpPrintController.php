<?php

namespace App\Http\Controllers\Help;

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Support\Brand\BrandAssets;
use App\Support\Help\HelpCentre;
use App\Support\PublicSite\AppQrCode;
use App\Support\PublicSite\LocalizedUrl;
use Illuminate\Contracts\View\View;
use RuntimeException;

/**
 * Printable A4 quick-start sheet of a role guide `/help/{guide}/print` (Phase 11 contract §8.2, ADR-131): logo,
 * quick-start text, QR code to the full guide, locale switch and a print button; "PDF" is the browser's "Save as PDF".
 * The route is `noindex`; topic guides have no sheet (404).
 */
class HelpPrintController extends Controller
{
    public function __invoke(HelpCentre $help, string $guide): View
    {
        $helpGuide = HelpGuide::fromSlug($guide);

        if ($helpGuide === null || ! $helpGuide->hasPrintSheet()) {
            abort(404);
        }

        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();

        try {
            $html = $help->quickStart($helpGuide, $locale);
        } catch (RuntimeException) {
            abort(404);
        }

        $params = ['guide' => $helpGuide->slug()];
        $guideUrl = LocalizedUrl::route('help.show', $params, $locale);

        return view('help.print', [
            'locale' => $locale,
            'title' => (string) __('help-ui.print.title', ['guide' => $helpGuide->getLabel()]),
            'html' => $html,
            'guideUrl' => $guideUrl,
            'qrSvg' => AppQrCode::svg($guideUrl, 120),
            'logoUrl' => BrandAssets::customLogoUrl() ?? asset(BrandAssets::LOGO_PNG),
            'brandName' => BrandAssets::fullName(),
            'printedOn' => now()->locale($locale->carbonLocale())->isoFormat('LL'),
            'switcher' => array_map(
                static fn (Locale $option): array => ['locale' => $option, 'url' => LocalizedUrl::route('help.print', $params, $option)],
                Locale::cases(),
            ),
        ]);
    }
}
