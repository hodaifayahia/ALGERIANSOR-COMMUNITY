<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * LMD study levels (Licence, Master, Doctorate).
 */
enum AcademicLevel: string implements HasLabel
{
    use HasTranslatedLabel;

    case L1 = 'l1';
    case L2 = 'l2';
    case L3 = 'l3';
    case M1 = 'm1';
    case M2 = 'm2';
    case Phd = 'phd';

    /**
     * The LMD cycle: `licence`, `master` or `doctorate`.
     */
    public function cycle(): string
    {
        return match ($this) {
            self::L1, self::L2, self::L3 => 'licence',
            self::M1, self::M2 => 'master',
            self::Phd => 'doctorate',
        };
    }

    /**
     * Translated name of the cycle (`enums.academic_cycle.<cycle>`).
     */
    public function cycleLabel(): string
    {
        $key = 'enums.academic_cycle.'.$this->cycle();
        $label = __($key);

        return is_string($label) ? $label : $key;
    }

    /**
     * Position in the curriculum, from 1 (L1) to 6 (PhD).
     */
    public function order(): int
    {
        return match ($this) {
            self::L1 => 1,
            self::L2 => 2,
            self::L3 => 3,
            self::M1 => 4,
            self::M2 => 5,
            self::Phd => 6,
        };
    }
}
