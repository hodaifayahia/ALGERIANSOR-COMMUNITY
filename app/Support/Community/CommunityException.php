<?php

namespace App\Support\Community;

use RuntimeException;

/**
 * A business refusal of a community service (Phase 4 contract §6), carrying a translated message that pages show in
 * a danger notification.
 */
final class CommunityException extends RuntimeException
{
    /**
     * A refusal with the message `community.errors.<key>`.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        $message = __('community.errors.'.$key, $replace);

        return new self(is_string($message) ? $message : $key);
    }
}
