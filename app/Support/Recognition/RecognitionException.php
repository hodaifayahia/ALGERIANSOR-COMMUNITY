<?php

namespace App\Support\Recognition;

use RuntimeException;

/**
 * A refused recognition write (points, badges, certificates; Phase 8 contract §6) with a translated message.
 */
final class RecognitionException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        return new self((string) __('recognition.errors.'.$key, $replace));
    }
}
