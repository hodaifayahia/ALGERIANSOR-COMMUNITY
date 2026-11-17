<?php

namespace App\Support\Messaging;

use RuntimeException;

/**
 * A business refusal of a messaging service (Phases 5-6 contract §6), carrying a translated message that pages show
 * in a danger notification.
 */
final class MessagingException extends RuntimeException
{
    /**
     * A refusal with the message `messaging.errors.<key>`.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        $message = __('messaging.errors.'.$key, $replace);

        return new self(is_string($message) ? $message : $key);
    }
}
