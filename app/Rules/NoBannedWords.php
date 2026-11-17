<?php

namespace App\Rules;

use App\Support\Community\BannedWordFilter;
use App\Support\Community\ContentSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses community text (rich HTML or plain) containing a banned word or phrase (ADR P4-G). The message never
 * names the word.
 */
class NoBannedWords implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $plain = str_contains($value, '<') ? app(ContentSanitizer::class)->toPlainText($value) : $value;

        if (app(BannedWordFilter::class)->containsBannedWord($plain)) {
            $fail(__('community.errors.banned_words'));
        }
    }
}
