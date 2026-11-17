<?php

namespace App\Support\PublicSite\Agreements;

/**
 * The only way presenters, JSON-LD and the content check read the ASR agreement (contract P3-O). Bound to
 * RegistryAgreementSource since Phase 8 (the registry's primary agreement, ADR P8-D).
 */
interface AgreementSource
{
    /**
     * The agreement in the locale (default: current), placeholder rule applied; null when no title survives.
     */
    public function current(?string $locale = null): ?AgreementSummary;

    /**
     * Manifest path => rule (`true`, or `when_signed` for fields required while the status is signed or active).
     *
     * @return array<string, true|'when_signed'>
     */
    public function requiredFields(): array;

    /**
     * The stored value of a manifest path (unstripped), for `asr:content-check`.
     */
    public function rawValue(string $manifestPath): mixed;
}
