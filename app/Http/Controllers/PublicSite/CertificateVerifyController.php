<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Support\Certificates\CertificateVerifier;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\Recognition\CertificateCode;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public certificate verification `/verify` and `/verify/{code}` (Phase 8 contract §8.3, ADR P8-K): the status (valid,
 * revoked, not found) with the holder name and title only, never the reason, dates or anything else; `noindex`
 * (non-indexable route), the code route throttled by `certificate-verify`.
 */
class CertificateVerifyController extends Controller
{
    public function form(): Response
    {
        return Inertia::render('verify/Show', [
            'code' => null,
            'result' => null,
            'formUrl' => LocalizedUrl::route('certificates.verify.form'),
        ]);
    }

    public function show(string $code, CertificateVerifier $verifier, CertificateCode $codes): Response
    {
        $certificate = $verifier->find($code);

        $result = $certificate === null
            ? ['status' => 'not_found']
            : [
                'status' => $certificate->status()->value,
                'holder_name' => $certificate->holder_name,
                'title' => $certificate->getTranslation('title', app()->getLocale()),
            ];

        return Inertia::render('verify/Show', [
            'code' => $codes->normalize($code) ?? Str::limit(trim($code), 32, ''),
            'result' => $result,
            'formUrl' => LocalizedUrl::route('certificates.verify.form'),
        ]);
    }
}
