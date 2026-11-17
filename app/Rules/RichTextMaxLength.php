<?php

namespace App\Rules;

use App\Support\Community\ContentSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Maximum length of community rich text counted in plain characters (tags and markup excluded).
 */
class RichTextMaxLength implements ValidationRule
{
    public function __construct(public readonly int $max) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        if (mb_strlen(app(ContentSanitizer::class)->toPlainText($value)) > $this->max) {
            $fail(__('community.errors.too_long', ['max' => $this->max]));
        }
    }
}
