<?php

namespace App\Support\Talents;

use RuntimeException;

/**
 * A refused talent-profile or certificate write (Phase 8 contract §6) with a translated message.
 */
final class TalentsException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        return new self((string) __('talents.errors.'.$key, $replace));
    }
}
