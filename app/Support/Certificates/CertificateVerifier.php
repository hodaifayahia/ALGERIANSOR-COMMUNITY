<?php

namespace App\Support\Certificates;

use App\Models\Certificate;
use App\Support\Recognition\CertificateCode;

/**
 * Finds a certificate by a visitor's code for `/verify` (Phase 8 contract §6, ADR P8-K): CertificateCode::normalize()
 * then an unscoped look-up. Core version (owner p8-talents).
 */
final class CertificateVerifier
{
    public function __construct(private readonly CertificateCode $codes) {}

    public function find(string $code): ?Certificate
    {
        $normalized = $this->codes->normalize($code);

        if ($normalized === null) {
            return null;
        }

        /** Verification is public and national: codes are unique across institutions. */
        return Certificate::withoutInstitutionScope()->where('code', $normalized)->first();
    }
}
