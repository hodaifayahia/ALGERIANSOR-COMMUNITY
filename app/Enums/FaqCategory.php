<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * FAQ groups (database/data/landing/faq.json). Each category is marked up as FAQPage JSON-LD on one canonical page only.
 */
enum FaqCategory: string implements HasLabel
{
    use HasTranslatedLabel;

    case General = 'general';
    case Students = 'students';
    case Teachers = 'teachers';
    case Partners = 'partners';
    case App = 'app';
    case Privacy = 'privacy';

    /**
     * In-page anchor of the category group, e.g. `faq-students`.
     */
    public function anchor(): string
    {
        return 'faq-'.$this->value;
    }

    /**
     * Display order of the groups (1–6).
     */
    public function order(): int
    {
        return match ($this) {
            self::General => 1,
            self::Students => 2,
            self::Teachers => 3,
            self::Partners => 4,
            self::App => 5,
            self::Privacy => 6,
        };
    }

    /**
     * The only page whose FAQPage JSON-LD carries this category (contract §5.3).
     */
    public function canonicalPage(): PublicPageKey
    {
        return match ($this) {
            self::General, self::Privacy => PublicPageKey::Home,
            self::App => PublicPageKey::App,
            self::Students => PublicPageKey::ForStudents,
            self::Teachers => PublicPageKey::ForTeachers,
            self::Partners => PublicPageKey::ForPartners,
        };
    }
}
