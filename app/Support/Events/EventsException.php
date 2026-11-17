<?php

namespace App\Support\Events;

use RuntimeException;

/**
 * A business refusal of an events service (Phases 5-6 contract §6), carrying a translated message that pages show
 * in a danger notification.
 */
final class EventsException extends RuntimeException
{
    /**
     * A refusal with the message `events.errors.<key>`.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        $message = __('events.errors.'.$key, $replace);

        return new self(is_string($message) ? $message : $key);
    }
}
