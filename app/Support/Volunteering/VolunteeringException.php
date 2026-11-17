<?php

namespace App\Support\Volunteering;

use RuntimeException;

/**
 * A business refusal of a volunteering service (Phases 5-6 contract §6), carrying a translated message that pages show
 * in a danger notification.
 */
final class VolunteeringException extends RuntimeException
{
    /**
     * A refusal with the message `volunteering.errors.<key>`.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        $message = __('volunteering.errors.'.$key, $replace);

        return new self(is_string($message) ? $message : $key);
    }
}
