<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\AppRelease;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * `install_guide` (/app): the APK installation steps (download → allow this source → open → sign in) with one
 * swappable screenshot per step (site images `install.<key>`, contract §9.4). Steps without a filled title are left
 * out; returns null when none is left.
 *
 * Payload `data`: array{steps: list<array{key: string, title: string, title_lang?: string, text: string|null,
 * text_lang?: string, image: array<string, mixed>|null}>, download_url: string|null}
 */
class InstallGuidePresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $steps = [];
        $stored = $section->contentValue('steps');

        foreach (is_array($stored) ? array_values($stored) : [] as $index => $step) {
            if (! is_array($step)) {
                continue;
            }

            $title = $context->localized($step['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $key = is_string($step['key'] ?? null) && $step['key'] !== '' ? $step['key'] : 'step-'.($index + 1);
            $entry = ['key' => $key];
            StoryTimelinePresenter::put($entry, 'title', $title);
            StoryTimelinePresenter::put($entry, 'text', $context->localized($step['text'] ?? null));
            $entry['image'] = SiteImageCatalog::has("install.{$key}") ? $context->image("install.{$key}", $title['text']) : null;
            $steps[] = $entry;
        }

        if ($steps === []) {
            return null;
        }

        return SectionPayload::static([
            'steps' => $steps,
            'download_url' => AppRelease::current()?->toPublicArray()['download_url'],
        ]);
    }
}
