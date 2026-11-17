<?php

namespace App\Support\Community;

use Dom\Element;
use Dom\HTMLDocument;

/**
 * Mentions in community rich text (Phase 4 contract §7, ADR P4-E): Filament's RichEditor writes them as
 * `<span data-type="mention" data-id="{user uuid}" data-label="…" data-char="@">@…</span>`. Parsed with PHP's
 * HTML5 parser, like Symfony's NativeParser.
 */
final class MentionParser
{
    /**
     * Mentioned ids (user UUIDs), unique, in document order.
     *
     * @return list<string>
     */
    public function extractIds(string $html): array
    {
        $body = $this->parse($html);

        if ($body === null) {
            return [];
        }

        $ids = [];

        foreach ($body->querySelectorAll('span') as $span) {
            $id = $this->mentionId($span);

            if ($id !== null && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Rewrites every span: known ids (the keys of $labelsByUuid, up to `asr.community.mentions_max` distinct users)
     * become clean mentions labelled from the server (`@` + label); every other span is unwrapped to its text.
     *
     * @param  array<string, string>  $labelsByUuid
     */
    public function normalize(string $html, array $labelsByUuid): string
    {
        $body = $this->parse($html);

        if ($body === null) {
            return '';
        }

        $max = max(0, (int) config('asr.community.mentions_max', 10));
        $kept = [];
        $document = $body->ownerDocument;

        foreach (iterator_to_array($body->querySelectorAll('span')) as $span) {
            $id = $this->mentionId($span);
            $isKnown = $id !== null && isset($labelsByUuid[$id]);

            if ($isKnown && (in_array($id, $kept, true) || count($kept) < $max)) {
                if (! in_array($id, $kept, true)) {
                    $kept[] = $id;
                }

                $label = $labelsByUuid[$id];

                foreach (iterator_to_array($span->attributes) as $attribute) {
                    $span->removeAttribute($attribute->name);
                }

                $span->setAttribute('data-type', 'mention');
                $span->setAttribute('data-id', $id);
                $span->setAttribute('data-label', $label);
                $span->setAttribute('data-char', '@');
                $span->textContent = '@'.$label;

                continue;
            }

            $span->replaceWith($document->createTextNode((string) $span->textContent));
        }

        return $body->innerHTML;
    }

    private function mentionId(Element $span): ?string
    {
        if ($span->getAttribute('data-type') !== 'mention') {
            return null;
        }

        $id = trim((string) $span->getAttribute('data-id'));

        return $id !== '' ? $id : null;
    }

    private function parse(string $html): ?Element
    {
        if (trim($html) === '') {
            return null;
        }

        $document = @HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html.'</body>', LIBXML_NOERROR, 'UTF-8');

        return $document->body;
    }
}
