<?php

use Symfony\Component\Finder\Finder;

/*
 * After a failed submission, the Inertia forms bring the member to the first invalid field instead of leaving the
 * error unannounced (WCAG 2.2 SC 3.3.1 and 4.1.3): focusFirstInvalid() moves focus there, or announces the field's
 * error when focus is already on it. Field errors are deliberately not live regions, because a step with five errors
 * would interrupt itself. No browser test runner is installed, so these tests check the wiring in the sources.
 */

function formErrorFocusSource(string $path): string
{
    $contents = file_get_contents(dirname(__DIR__, 3).'/'.$path);

    expect($contents)->toBeString("{$path} must exist");

    return (string) $contents;
}

/**
 * Sources of the Inertia pages that submit a useForm form with kit fields, keyed by project-relative path.
 *
 * @return array<string, string>
 */
function formErrorFocusPages(): array
{
    $pages = [];
    $finder = Finder::create()->files()->in(dirname(__DIR__, 3).'/resources/js/pages')->name('*.vue')->sortByName();

    foreach ($finder as $file) {
        $source = $file->getContents();

        if (str_contains($source, 'useForm(') && str_contains($source, '<Field')) {
            $pages['resources/js/pages/'.str_replace('\\', '/', $file->getRelativePathname())] = $source;
        }
    }

    return $pages;
}

test('the form kit focuses the first invalid control, or announces its error when focus is already there', function (): void {
    expect(formErrorFocusSource('resources/js/components/ui/focus-first-invalid.ts'))
        ->toContain('export async function focusFirstInvalid(root: ParentNode | null | undefined): Promise<boolean>')
        ->toContain('[aria-invalid="true"]')
        ->toContain("'data-field-error'")
        ->toContain("'aria-live'")
        ->and(formErrorFocusSource('resources/js/components/ui/FieldError.vue'))
        ->toContain('data-field-error')
        ->not->toMatch('/\srole=|aria-live/');
});

test('every Inertia form page brings the member to the first invalid field after a failed submission', function (): void {
    $pages = formErrorFocusPages();
    $problems = [];

    foreach ($pages as $path => $source) {
        if (! str_contains($source, "from '@/components/ui/focus-first-invalid';")) {
            $problems[] = "{$path} does not import focusFirstInvalid from '@/components/ui/focus-first-invalid'.";
        }

        if (preg_match('/\bfocusFirstInvalid\(/', $source) !== 1) {
            $problems[] = "{$path} never calls focusFirstInvalid().";
        }

        $submissions = (int) preg_match_all('/\.(?:post|put|patch|delete)\(/', $source);
        $errorHandlers = (int) preg_match_all('/\bonError\s*:/', $source);

        if ($errorHandlers < $submissions) {
            $problems[] = "{$path} submits {$submissions} time(s) but passes onError {$errorHandlers} time(s).";
        }
    }

    expect(array_keys($pages))->toContain('resources/js/pages/auth/Login.vue', 'resources/js/pages/auth/Register.vue')
        ->and($problems)->toBeEmpty(
            "Call focusFirstInvalid() from the onError of every submission:\n  ".implode(PHP_EOL.'  ', $problems),
        );
});

test('the registration wizard brings the member to the first invalid field when a step fails its checks', function (): void {
    preg_match('/^function next\(\): void \{\R(.*?)^\}/ms', formErrorFocusSource('resources/js/pages/auth/Register.vue'), $next);

    expect($next[1] ?? null)->toBeString('Register.vue must define function next(): void.')
        ->and(str_contains($next[1] ?? '', 'focusFirstInvalid('))
        ->toBeTrue('next() in Register.vue must call focusFirstInvalid() when validateStep() fails.');
});
