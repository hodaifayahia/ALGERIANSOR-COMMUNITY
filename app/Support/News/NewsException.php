<?php

namespace App\Support\News;

use RuntimeException;

/**
 * A refused news or newsletter write (Phase 8 contract §6) with a translated message.
 */
final class NewsException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        return new self((string) __('news.errors.'.$key, $replace));
    }
}
