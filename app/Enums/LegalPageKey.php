<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Legal pages of the public site (fixed Vue pages, not section-builder pages), localized like the builder pages.
 */
enum LegalPageKey: string implements HasLabel
{
    use HasTranslatedLabel;

    case Privacy = 'privacy';
    case Terms = 'terms';
    case Cookies = 'cookies';

    public function routeName(): string
    {
        return $this->value;
    }

    public function path(): string
    {
        return $this->value;
    }
}
