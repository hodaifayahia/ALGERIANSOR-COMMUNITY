<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\IconCatalog;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `app_permissions` (/app): the Android permissions the app asks for and why (camera, location, notifications),
 * the privacy summary of #2 §3.20.C. Returns null when no permission has a filled title.
 *
 * Payload `data`: array{items: list<array{key: string, icon: string, title: string, text: string|null, text_lang?: string}>,
 * note: string|null, note_lang?: string}
 */
class AppPermissionsPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $items = [];
        $stored = $section->contentValue('items');

        foreach (is_array($stored) ? array_values($stored) : [] as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->text($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $entry = [
                'key' => is_string($item['key'] ?? null) && $item['key'] !== '' ? $item['key'] : 'permission-'.($index + 1),
                'icon' => IconCatalog::normalize(is_string($item['icon'] ?? null) ? $item['icon'] : null),
                'title' => $title,
            ];
            StoryTimelinePresenter::put($entry, 'text', $context->localized($item['text'] ?? null));
            $items[] = $entry;
        }

        if ($items === []) {
            return null;
        }

        $data = ['items' => $items];
        StoryTimelinePresenter::put($data, 'note', $context->localized($section->contentValue('note')));

        return SectionPayload::static($data);
    }
}
