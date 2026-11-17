<?php

namespace App\Support\Community;

/**
 * Rich text ready to store (CommunityContent::prepare()): sanitised HTML with normalised mentions, its plain text and
 * the ids of the users it mentions.
 */
final readonly class PreparedContent
{
    /**
     * @param  list<int>  $mentionedUserIds
     */
    public function __construct(
        public string $html,
        public string $plainText,
        public array $mentionedUserIds,
    ) {}
}
