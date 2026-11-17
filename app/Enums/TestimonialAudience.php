<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Who a testimonial speaks for (filters the testimonials section per audience page).
 */
enum TestimonialAudience: string implements HasLabel
{
    use HasTranslatedLabel;

    case Student = 'student';
    case Teacher = 'teacher';
    case Partner = 'partner';
    case Alumni = 'alumni';
}
