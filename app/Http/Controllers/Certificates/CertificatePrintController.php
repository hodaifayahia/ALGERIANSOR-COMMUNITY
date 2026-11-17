<?php

namespace App\Http\Controllers\Certificates;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\User;
use App\Support\Brand\BrandAssets;
use App\Support\PublicSite\AppQrCode;
use App\Support\PublicSite\LocalizedUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The printable certificate page (Phase 8 contract §8.3, ADR P8-K): standalone A4 landscape HTML (no Vite, no
 * third-party request) in `?lang=` ar/fr/en (default: the app locale) with the verification QR code (AppQrCode),
 * authorised by CertificatePolicy::print (404 otherwise), `noindex`.
 */
class CertificatePrintController extends Controller
{
    public function __invoke(Request $request, string $certificate): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && Str::isUuid($certificate), 404);

        /** Holders and national administrators read across institutions; the policy decides. */
        $record = Certificate::withoutInstitutionScope()
            ->where('uuid', $certificate)
            ->with(['institution', 'user'])
            ->first();

        abort_if($record === null || ! $user->can('print', $record), 404);

        $locale = Locale::tryFrom((string) $request->query('lang')) ?? Locale::tryFrom(App::getLocale()) ?? Locale::default();
        App::setLocale($locale->value);

        $verifyUrl = LocalizedUrl::route('certificates.verify', ['code' => $record->code], $locale);

        return response()
            ->view('certificates.print', [
                'certificate' => $record,
                'locale' => $locale,
                'locales' => Locale::cases(),
                'title' => $record->getTranslation('title', $locale->value),
                'institution' => $record->institution?->getTranslation('name', $locale->value),
                'issuedOn' => $record->issued_at->locale($locale->carbonLocale())->isoFormat('LL'),
                'hours' => $record->hours !== null ? rtrim(rtrim((string) $record->hours, '0'), '.') : null,
                'verifyUrl' => $verifyUrl,
                'qrSvg' => AppQrCode::svg($verifyUrl, 160),
                'logoUrl' => BrandAssets::customLogoUrl() ?? asset(BrandAssets::LOGO_PNG),
                'brandName' => BrandAssets::fullName(),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
