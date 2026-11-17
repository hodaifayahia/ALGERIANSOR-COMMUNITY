<?php

use Symfony\Component\Finder\Finder;

/*
 * No request to a third-party origin during page load (Phase 3 contract §10.4, P3-G; CLAUDE.md rule 10, Law 18-07):
 * fonts, images, scripts, styles, maps and videos are served by this site. The templates, scripts and styles of
 * resources/js, resources/views and resources/css may name another origin only when it is on the allowlist below,
 * each entry justified and limited to the files that need it.
 */

/**
 * Host => [reason, files allowed to name it (project-relative; null = any file)].
 *
 * @return array<string, array{reason: string, files: list<string>|null}>
 */
function frontendThirdPartyAllowlist(): array
{
    return [
        'www.youtube-nocookie.com' => [
            'reason' => 'Privacy-enhanced YouTube embed, inserted only after the visitor presses play (VideoFacade, P3-G).',
            'files' => ['resources/js/components/site/VideoFacade.vue'],
        ],
        'www.youtube.com' => [
            'reason' => 'Plain "Watch on YouTube" link next to the video facade: opened by a click, never loaded by the page.',
            'files' => ['resources/js/components/site/VideoFacade.vue'],
        ],
        'www.openstreetmap.org' => [
            'reason' => 'Plain link to the location on the map (contract §4.4 map_url): opened by a click, no tiles are loaded.',
            'files' => null,
        ],
        'schema.org' => [
            'reason' => 'JSON-LD @context identifier: a vocabulary name, never fetched by browsers.',
            'files' => null,
        ],
        'www.w3.org' => [
            'reason' => 'XML namespace identifiers of inline SVG (xmlns): never fetched.',
            'files' => null,
        ],
    ];
}

/**
 * Every origin named in the front-end sources, with where it appears.
 *
 * @return list<array{host: string, file: string, line: int}>
 */
function frontendNamedOrigins(): array
{
    $roots = array_filter([base_path('resources/js'), base_path('resources/views'), base_path('resources/css')], is_dir(...));

    $finder = Finder::create()->files()->in($roots)->name(['*.vue', '*.ts', '*.js', '*.css', '*.php', '*.json'])->sortByName();

    // An absolute URL (http:// or https://) or a protocol-relative one ("//host" after a quote, a parenthesis or "=").
    $pattern = '~(?:https?:|(?<=["\'(=]))//((?:[a-z0-9-]+\.)+[a-z]{2,})~i';
    $origins = [];

    foreach ($finder as $file) {
        $relative = ltrim(str_replace(base_path(), '', $file->getPathname()), '/');

        foreach (file($file->getPathname()) ?: [] as $index => $line) {
            preg_match_all($pattern, $line, $matches);

            foreach ($matches[1] as $host) {
                $origins[] = ['host' => strtolower($host), 'file' => $relative, 'line' => $index + 1];
            }
        }
    }

    return $origins;
}

it('names no third-party origin outside the justified allowlist', function (): void {
    $allowlist = frontendThirdPartyAllowlist();
    $violations = [];

    foreach (frontendNamedOrigins() as ['host' => $host, 'file' => $file, 'line' => $line]) {
        $entry = $allowlist[$host] ?? null;

        if ($entry === null || ($entry['files'] !== null && ! in_array($file, $entry['files'], true))) {
            $violations[] = "{$file}:{$line}  {$host}";
        }
    }

    expect($violations)->toBeEmpty(
        "Third-party origins found in front-end sources (serve the file from this site, or justify it in the allowlist):\n  "
        .implode(PHP_EOL.'  ', $violations),
    );
});

it('keeps every allowlist entry justified and still needed', function (): void {
    $hosts = array_unique(array_column(frontendNamedOrigins(), 'host'));
    $problems = [];

    foreach (frontendThirdPartyAllowlist() as $host => $entry) {
        if (trim($entry['reason']) === '') {
            $problems[] = "{$host} has no reason.";
        }

        if ($entry['files'] !== null && ! in_array($host, $hosts, true)) {
            $problems[] = "{$host} is no longer named by its files; remove the entry.";
        }
    }

    expect($problems)->toBeEmpty(implode(PHP_EOL, $problems));
});

it('embeds an iframe only in the video facade, after the visitor pressed play', function (): void {
    $files = Finder::create()->files()->in([base_path('resources/js'), base_path('resources/views')])
        ->name(['*.vue', '*.blade.php'])
        ->contains('/<iframe\b/i');

    $paths = array_map(
        fn (SplFileInfo $file): string => ltrim(str_replace(base_path(), '', $file->getPathname()), '/'),
        iterator_to_array($files, false),
    );

    sort($paths);

    // The admin preview (contract §9.2) frames the same-origin signed public.preview URL, inside the admin panel only.
    expect($paths)->toBe([
        'resources/js/components/site/VideoFacade.vue',
        'resources/views/filament/admin/public-pages/preview.blade.php',
    ]);

    $preview = (string) file_get_contents(base_path('resources/views/filament/admin/public-pages/preview.blade.php'));

    expect($preview)->toContain('src="{{ $url }}"')
        ->and($preview)->toContain('$this->previewUrl()');

    $facade = (string) file_get_contents(base_path('resources/js/components/site/VideoFacade.vue'));

    expect($facade)
        ->toMatch('/<iframe\s+v-if="playing && embedUrl"/')
        ->toContain('const playing = ref(false);')
        ->not->toContain('ytimg');
});

it('loads no remote stylesheet, script or font', function (): void {
    $sources = Finder::create()->files()->in([base_path('resources/js'), base_path('resources/views'), base_path('resources/css')])
        ->name(['*.vue', '*.blade.php', '*.css']);

    $remote = [];

    foreach ($sources as $file) {
        $contents = $file->getContents();

        if (preg_match('~@import\s+(?:url\()?["\']?(?:https?:)?//|<script[^>]+src="(?:https?:)?//|<link[^>]+href="(?:https?:)?//~i', $contents) === 1) {
            $remote[] = $file->getRelativePathname();
        }
    }

    expect($remote)->toBeEmpty('Remote assets referenced in: '.implode(', ', $remote));
});
