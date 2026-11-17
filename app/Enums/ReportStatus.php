<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a content report: open (counts towards the automatic hide), dismissed without action, or actioned (the
 * content was hidden or removed). Resolved reports are pruned after `asr.community.report_retention_days`.
 */
enum ReportStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Open = 'open';
    case Dismissed = 'dismissed';
    case Actioned = 'actioned';

    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Dismissed => 'gray',
            self::Actioned => 'success',
        };
    }
}
