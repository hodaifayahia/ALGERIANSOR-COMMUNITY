<?php

use Symfony\Component\Finder\Finder;

/*
 * Mobile-friendliness guards (Phase 9 contract §7.5): static scans of the templates, no browser. Target: 360 px CSS
 * width, RTL and LTR. Physical direction utilities are guarded separately (tests/Feature/I18n/LogicalDirectionClassesTest).
 */

const RESPONSIVE_TARGET_PX = 360;

/**
 * Lines above a match searched for an `overflow-x-auto` ancestor.
 */
const RESPONSIVE_WRAPPER_LOOKBEHIND = 8;

/**
 * Justified exceptions: project-relative path => reason.
 *
 * @var array<string, string> $exemptFiles
 */
$exemptFiles = [
    'resources/views/filament/admin/widgets/chart-table.blade.php' => 'Screen-reader alternative of a chart, visually hidden by Filament.',
    'resources/views/certificates/print.blade.php' => 'A4 print layout (PDF), not a screen page.',
];

/**
 * Project-relative paths of the Blade views and Vue components (mail templates excluded: e-mail clients, not screens).
 *
 * @return list<string>
 */
function responsiveTemplates(): array
{
    $finder = Finder::create()
        ->files()
        ->in([resource_path('views'), resource_path('js')])
        ->name(['*.blade.php', '*.vue'])
        ->notPath(['vendor/mail', 'mail/'])
        ->sortByName();

    $paths = [];

    foreach ($finder as $file) {
        $paths[] = ltrim(str_replace(base_path(), '', $file->getPathname()), '/');
    }

    return $paths;
}

/**
 * Whether line $index of $lines, or one of the few lines above it, opens an `overflow-x-auto` container.
 *
 * @param  list<string>  $lines
 */
function insideHorizontalScroller(array $lines, int $index): bool
{
    for ($i = $index; $i >= max(0, $index - RESPONSIVE_WRAPPER_LOOKBEHIND); $i--) {
        if (str_contains($lines[$i], 'overflow-x-auto')) {
            return true;
        }
    }

    return false;
}

/**
 * Pixel width of an arbitrary Tailwind length (`640px`, `40rem` at the 16 px root size).
 */
function responsiveLengthPx(string $value, string $unit): float
{
    return $unit === 'rem' ? (float) $value * 16 : (float) $value;
}

test('the scan covers the panel views and the public site', function (): void {
    $templates = responsiveTemplates();

    expect($templates)->toContain('resources/views/filament/community/partials/comment-thread.blade.php')
        ->and($templates)->toContain('resources/js/pages/news/Show.vue')
        ->and(collect($templates)->filter(fn (string $path): bool => str_contains($path, 'vendor/mail')))->toBeEmpty();
});

test('no fixed width wider than the 360 px target outside a horizontal scroller', function () use ($exemptFiles): void {
    $violations = [];

    foreach (responsiveTemplates() as $path) {
        if (isset($exemptFiles[$path])) {
            continue;
        }

        $lines = file(base_path($path)) ?: [];

        foreach ($lines as $index => $line) {
            preg_match_all('/(?<![\w:-])((?:min-)?w)-\[(\d+(?:\.\d+)?)(px|rem)\]/', $line, $arbitrary, PREG_SET_ORDER);

            foreach ($arbitrary as [$match, , $value, $unit]) {
                if (responsiveLengthPx($value, $unit) > RESPONSIVE_TARGET_PX && ! insideHorizontalScroller($lines, $index)) {
                    $violations[] = sprintf('%s:%d  %s', $path, $index + 1, $match);
                }
            }

            // Unprefixed spacing-scale widths: w-91 and above (4 px per step) exceed 360 px.
            preg_match_all('/(?<![\w:\[-])((?:min-)?w-(\d+))(?![\w\[\/.-])/', $line, $scale, PREG_SET_ORDER);

            foreach ($scale as [$match, , $steps]) {
                if ((int) $steps * 4 > RESPONSIVE_TARGET_PX && ! str_contains($line, 'max-w-full') && ! insideHorizontalScroller($lines, $index)) {
                    $violations[] = sprintf('%s:%d  %s', $path, $index + 1, $match);
                }
            }
        }
    }

    expect($violations)->toBeEmpty(
        "Fixed widths wider than 360 px (Phase 9 §7.5). Prefix them with a breakpoint (sm:/md:), add max-w-full, or wrap\n"
        ."the element in an overflow-x-auto container:\n  ".implode(PHP_EOL.'  ', $violations),
    );
});

test('every custom table sits inside an overflow-x-auto container', function () use ($exemptFiles): void {
    $violations = [];

    foreach (responsiveTemplates() as $path) {
        if (isset($exemptFiles[$path])) {
            continue;
        }

        $lines = file(base_path($path)) ?: [];

        foreach ($lines as $index => $line) {
            if (preg_match('/<table\b/', $line) === 1 && ! insideHorizontalScroller($lines, $index)) {
                $violations[] = sprintf('%s:%d', $path, $index + 1);
            }
        }
    }

    expect($violations)->toBeEmpty(
        "Tables must scroll horizontally on narrow screens (Phase 9 §7.5): wrap them in <div class=\"overflow-x-auto\">.\n  "
        .implode(PHP_EOL.'  ', $violations),
    );
});

test('wide Filament tables hide secondary columns on small screens', function (): void {
    $violations = [];

    $finder = Finder::create()->files()->in(app_path('Filament'))->name('*.php')->notPath('Exports');

    foreach ($finder as $file) {
        $source = (string) file_get_contents($file->getPathname());
        $columns = preg_match_all('/\b\w+Column::make\(/', $source);

        if ($columns >= 6 && preg_match('/->(visibleFrom|hiddenFrom|toggleable)\(/', $source) !== 1) {
            $violations[] = ltrim(str_replace(base_path(), '', $file->getPathname()), '/')." ({$columns} columns)";
        }
    }

    expect($violations)->toBeEmpty(
        "Tables with 6+ columns must keep title + status + actions on mobile and mark secondary columns\n"
        ."->visibleFrom('md') or ->toggleable() (Phase 9 §7.5):\n  ".implode(PHP_EOL.'  ', $violations),
    );
});

test('every exempt file still exists and has a reason', function () use ($exemptFiles): void {
    foreach ($exemptFiles as $path => $reason) {
        expect(file_exists(base_path($path)))->toBeTrue("{$path} no longer exists; remove the exemption.")
            ->and(trim($reason))->not->toBe('');
    }
});

test('the public layout declares a responsive viewport', function (): void {
    $layout = (string) file_get_contents(resource_path('views/app.blade.php'));

    expect($layout)->toMatch('/<meta\s+name="viewport"\s+content="width=device-width,\s*initial-scale=1/');
});
