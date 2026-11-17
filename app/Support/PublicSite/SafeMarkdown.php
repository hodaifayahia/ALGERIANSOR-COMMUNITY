<?php

namespace App\Support\PublicSite;

use Illuminate\Support\Str;

/**
 * The only way a Markdown field reaches a public page (contract P3-N): `rich_text` bodies, the company's full story,
 * FAQ answers and release changelogs. Raw HTML is stripped and unsafe links (`javascript:`, `data:`…) are removed by
 * league/commonmark, so the output can be bound with `v-html`. Images render as their alternative text
 * (ImageAltTextExtension), so no Markdown field makes a page load a file from another host.
 */
final class SafeMarkdown
{
    public static function render(?string $markdown): ?string
    {
        if ($markdown === null || trim($markdown) === '') {
            return null;
        }

        $html = trim((string) Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ], [new ImageAltTextExtension]));

        return $html === '' ? null : $html;
    }
}
