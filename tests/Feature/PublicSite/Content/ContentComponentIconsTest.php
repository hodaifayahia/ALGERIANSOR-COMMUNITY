<?php

use Symfony\Component\Finder\Finder;

/*
 * Directional icons of the Vue sources (golden rule 4, contract §10.7). An icon that points along the line, such as
 * the "opens externally" arrow, is mirrored on right-to-left pages with `mirrorClass`, as the public layout and the
 * UI kit do: Arabic media mentions, team links and section links then show the same up-left arrow as the footer and
 * the video and map facades. There is no browser test runner, so the guard reads the component sources. It started
 * with the content library and covers every page, layout and component since the Phase 3 gate.
 */

it('mirrors every horizontal directional icon of the Vue sources on right-to-left pages', function (): void {
    $files = Finder::create()->files()->in(resource_path('js'))->name('*.vue')->sortByName();
    $checked = 0;
    $problems = [];

    foreach ($files as $file) {
        $source = $file->getContents();
        preg_match_all('/<(?:ExternalLink|ArrowUpRight|ArrowRight|ArrowLeft|ChevronRight|ChevronLeft)\b[^>]*>/', $source, $icons);

        foreach ($icons[0] as $icon) {
            $checked++;

            if (! preg_match('/:class="[^"]*\bmirrorClass\b[^"]*"/', $icon)) {
                $problems[] = "{$file->getRelativePathname()}: {$icon}";
            }
        }

        if ($icons[0] !== [] && ! preg_match("/import\s*\{[^}]*\bmirrorClass\b[^}]*\}\s*from\s*'@\/composables\/useDirection';/", $source)) {
            $problems[] = "{$file->getRelativePathname()}: mirrorClass is not imported from @/composables/useDirection";
        }
    }

    expect($checked)->toBeGreaterThan(0)
        ->and($problems)->toBeEmpty("Directional icons that keep their direction on Arabic pages:\n  ".implode(PHP_EOL.'  ', $problems));
});
