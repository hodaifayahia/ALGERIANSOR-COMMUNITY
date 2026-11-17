<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle of a partnership agreement (the ASR agreement now, the agreements registry in Phase 9).
 */
enum AgreementStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Proposed = 'proposed';
    case UnderNegotiation = 'under_negotiation';
    case Signed = 'signed';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';

    /**
     * Signed and active agreements must state their signing date, start date and signatories.
     */
    public function requiresSigningDetails(): bool
    {
        return in_array($this, [self::Signed, self::Active], true);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Proposed => 'gray',
            self::UnderNegotiation => 'warning',
            self::Signed => 'info',
            self::Active => 'success',
            self::Expired, self::Terminated => 'danger',
        };
    }
}
