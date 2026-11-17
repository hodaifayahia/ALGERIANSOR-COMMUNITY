<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Platform of a device registered through the mobile API (Phase 9 contract §2, ADR P9-H) for future push messages.
 */
enum DevicePlatform: string implements HasLabel
{
    use HasTranslatedLabel;

    case Android = 'android';
    case Ios = 'ios';
    case Web = 'web';
}
