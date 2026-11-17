<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\AppRelease;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `app_requirements` (/app): what a phone needs to run the app (contract §3.2). Items may contain the tokens `{size}`
 * (the current APK's size, formatted by the component in the page's locale) and `{min_android}` (the release's
 * minimum Android version, else 8.0). An item that needs `{size}` is left out while no release is published.
 *
 * Payload `data`: array{items: list<string>, size_bytes: int|null, min_android: string}
 */
class AppRequirementsPresenter implements SectionPresenter
{
    public const string SIZE_TOKEN = '{size}';

    public const string MIN_ANDROID_TOKEN = '{min_android}';

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $release = AppRelease::current();
        $sizeBytes = $release?->size_bytes;
        $minAndroid = $release->min_android ?? '8.0';
        $items = [];
        $stored = $section->contentValue('items');

        foreach (is_array($stored) ? $stored : [] as $item) {
            $text = $context->text($item);

            if ($text === null || ($sizeBytes === null && str_contains($text, self::SIZE_TOKEN))) {
                continue;
            }

            $items[] = str_replace(self::MIN_ANDROID_TOKEN, $minAndroid, $text);
        }

        if ($items === []) {
            return null;
        }

        return SectionPayload::static([
            'items' => $items,
            'size_bytes' => $sizeBytes,
            'min_android' => $minAndroid,
        ]);
    }
}
