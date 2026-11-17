<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicPageKey;
use App\Models\PageSection;
use App\Support\PublicSite\Modules;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * The platform tour (contract §3.2 `feature_tour`): one tab per feature with its bullets and web/app screenshots
 * (site images `feature.<key>.web|app`). A tab whose module is not available yet (`Modules::available()`, every
 * module in Phase 3) is flagged `available: false` (the component shows "Coming soon") and links to the programme's
 * pillars instead of a page that does not exist yet. `options.tab_keys` limits and orders the tabs (null = all).
 */
final class FeatureTourPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{tablist_label: string|null, tabs: list<array{key: string, icon: string, label: string, title: string|null, bullets: list<string>, href: string|null, available: bool, web_image: array<string, mixed>|null, app_image: array<string, mixed>|null}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $tabs = [];

        foreach ($this->orderedTabs($section) as $tab) {
            $key = is_string($tab['key'] ?? null) ? $tab['key'] : null;
            $label = $context->text($tab['label'] ?? null);

            if ($key === null || $label === null) {
                continue;
            }

            $flag = is_string($tab['feature_flag'] ?? null) && $tab['feature_flag'] !== '' ? $tab['feature_flag'] : null;
            $available = $flag === null || Modules::available($flag);
            $bullets = [];

            foreach (is_array($tab['bullets'] ?? null) ? $tab['bullets'] : [] as $bullet) {
                $text = $context->text($bullet);

                if ($text !== null) {
                    $bullets[] = $text;
                }
            }

            $tabs[] = [
                'key' => $key,
                'icon' => is_string($tab['icon'] ?? null) && $tab['icon'] !== '' ? $tab['icon'] : 'circle-help',
                'label' => $label,
                'title' => $context->text($tab['title'] ?? null),
                'bullets' => $bullets,
                'href' => $available ? $context->href(is_string($tab['href'] ?? null) ? $tab['href'] : null) : $this->pillarsHref($context),
                'available' => $available,
                'web_image' => $this->image("feature.{$key}.web", $context),
                'app_image' => $this->image("feature.{$key}.app", $context),
            ];
        }

        if ($tabs === []) {
            return null;
        }

        return SectionPayload::static([
            'tablist_label' => $context->text($section->contentValue('tablist_label')),
            'tabs' => $tabs,
        ]);
    }

    /**
     * The stored tabs, limited to and ordered by `options.tab_keys` when it is set.
     *
     * @return list<array<string, mixed>>
     */
    private function orderedTabs(PageSection $section): array
    {
        $tabs = array_values(array_filter((array) $section->contentValue('tabs', []), is_array(...)));
        $keys = $section->option('tab_keys');

        if (! is_array($keys) || $keys === []) {
            return $tabs;
        }

        $byKey = [];

        foreach ($tabs as $tab) {
            if (is_string($tab['key'] ?? null)) {
                $byKey[$tab['key']] = $tab;
            }
        }

        $ordered = [];

        foreach ($keys as $key) {
            if (is_string($key) && isset($byKey[$key])) {
                $ordered[] = $byKey[$key];
            }
        }

        return $ordered;
    }

    /**
     * Where a "coming soon" feature points: the pillars of the about page.
     */
    private function pillarsHref(SectionContext $context): ?string
    {
        return $context->page === PublicPageKey::About ? '#pillars' : $context->href('/about#pillars');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function image(string $key, SectionContext $context): ?array
    {
        return SiteImageCatalog::has($key) ? $context->image($key) : null;
    }
}
