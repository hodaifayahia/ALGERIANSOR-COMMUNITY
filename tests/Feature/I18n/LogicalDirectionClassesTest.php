<?php

use Symfony\Component\Finder\Finder;
use Tests\Feature\I18n\Support\PhysicalDirectionClasses;
use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * RTL-first (golden rule 4): Vue components, TypeScript helpers (cva/cn class lists) and Blade views
 * use logical utilities (ms-/me-/ps-/pe-/start-/end-/text-start/text-end/border-s/rounded-s…) so that
 * the layout mirrors itself in Arabic. Physical utilities (ml-, pr-, left-, text-right, border-l,
 * rounded-tr…) and physical CSS declarations (margin-left, text-align: right…) are reported with
 * file:line and their logical replacement. Classes scoped with rtl: or ltr: are accepted.
 */

/**
 * Justified exceptions: project-relative path => [reported class or declaration => reason].
 * Example: 'resources/views/vendor/mail/html/layout.blade.php' => ['text-align: left' => 'Outlook ignores logical properties.'],
 *
 * @var array<string, array<string, string>> $allowlist
 */
$allowlist = [];

/**
 * Project-relative paths of the template sources the guard scans.
 *
 * @return list<string>
 */
function directionGuardedFiles(): array
{
    $roots = array_values(array_filter(
        [TranslationCatalog::path('resources/js'), TranslationCatalog::path('resources/views')],
        is_dir(...),
    ));

    if ($roots === []) {
        return [];
    }

    $finder = Finder::create()
        ->files()
        ->in($roots)
        ->name(['*.vue', '*.ts', '*.blade.php'])
        ->notName('*.d.ts')
        ->sortByName();

    $paths = [];

    foreach ($finder as $file) {
        $paths[] = ltrim(str_replace(TranslationCatalog::path(), '', $file->getPathname()), '/');
    }

    return $paths;
}

test('templates use logical direction utilities only', function () use ($allowlist): void {
    $violations = [];

    foreach (directionGuardedFiles() as $path) {
        foreach (file(TranslationCatalog::path($path)) ?: [] as $index => $line) {
            foreach (PhysicalDirectionClasses::inLine($line) as $finding) {
                if (isset($allowlist[$path][$finding['match']])) {
                    continue;
                }

                $violations[] = sprintf('%s:%d  %s  →  %s', $path, $index + 1, $finding['match'], $finding['suggestion']);
            }
        }
    }

    expect($violations)->toBeEmpty(
        "Physical-direction styling found (RTL-first, golden rule 4). Use the logical replacement, or add a justified\n"
        ."exception to \$allowlist in tests/Feature/I18n/LogicalDirectionClassesTest.php:\n  "
        .implode(PHP_EOL.'  ', $violations),
    );
});

test('every allowlisted exception is justified and still needed', function () use ($allowlist): void {
    $problems = [];

    foreach ($allowlist as $path => $exceptions) {
        $source = TranslationCatalog::exists($path) ? (string) file_get_contents(TranslationCatalog::path($path)) : null;

        foreach ($exceptions as $match => $reason) {
            if (trim($reason) === '') {
                $problems[] = "{$path}: {$match} has no reason.";
            } elseif ($source === null || ! str_contains($source, $match)) {
                $problems[] = "{$path}: {$match} no longer occurs; remove the exception.";
            }
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});
