<?php

namespace App\Support\Partners;

use RuntimeException;

/**
 * A refused agreements-registry write (Phase 8 contract §6) with a translated message.
 */
final class AgreementsException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        return new self((string) __('agreements.errors.'.$key, $replace));
    }
}
