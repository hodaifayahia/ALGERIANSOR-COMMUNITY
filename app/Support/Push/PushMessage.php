<?php

namespace App\Support\Push;

/**
 * A push notification sent to a member's devices (Phase 10 contract §6.4): the text of the in-app notification, a
 * same-host URL opened on tap and the notification category.
 */
final readonly class PushMessage
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url,
        public string $category,
    ) {}

    /**
     * @return array{title: string, body: string, url: string|null, category: string}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'category' => $this->category,
        ];
    }
}
