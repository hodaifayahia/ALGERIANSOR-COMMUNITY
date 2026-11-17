<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Verification result of a certificate code (Phase 8 contract ADR P8-K); computed, never stored.
 */
enum CertificateStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Valid = 'valid';
    case Revoked = 'revoked';
    case NotFound = 'not_found';

    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Revoked => 'danger',
            self::NotFound => 'gray',
        };
    }
}
