<?php

namespace App\Support\Community;

use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Strict sanitizer of community rich text (Phase 4 contract §7, ADR P4-D), separate from Filament's permissive one:
 * a short list of formatting elements, mention spans (data attributes only), and http/https/mailto links that always
 * open in a new tab with `rel="nofollow ugc noopener noreferrer"`. Common wrappers keep their text; every other
 * element (scripts, styles, embedded content, forms, unknown tags) is dropped with its content. Applied on write and again on output (safeBody()).
 */
final class ContentSanitizer
{
    /**
     * Elements whose content is dropped with them.
     *
     * @var list<string>
     */
    private const array DROPPED_ELEMENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'form', 'input',
        'button', 'select', 'textarea', 'img', 'video', 'audio', 'canvas', 'link', 'meta', 'base', 'frame', 'frameset',
    ];

    /**
     * Wrappers removed while their content is kept (pasted text). Any other element is dropped with its content.
     *
     * @var list<string>
     */
    private const array BLOCKED_ELEMENTS = [
        'div', 'section', 'article', 'header', 'footer', 'main', 'aside', 'nav', 'address', 'center', 'font', 'small',
        'big', 'sub', 'sup', 'mark', 'del', 'ins', 'abbr', 'cite', 'q', 'dfn', 'kbd', 'samp', 'var', 'time', 'bdi',
        'bdo', 'label', 'h1', 'h4', 'h5', 'h6', 'dl', 'dt', 'dd', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th',
        'caption', 'figure', 'figcaption', 'details', 'summary',
    ];

    private ?HtmlSanitizer $sanitizer = null;

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        return trim($this->sanitizer()->sanitize($html));
    }

    /**
     * Plain text of rich text: tags stripped, entities decoded, whitespace collapsed.
     */
    public function toPlainText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|template|noscript)\b[^>]*>.*?</\1\s*>#is', ' ', $html) ?? $html;
        $withBreaks = preg_replace('#<(br|/p|/li|/h2|/h3|/blockquote|/pre|hr)[^>]*>#i', '$0 ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    public function excerpt(string $html, int $limit = 140): string
    {
        return Str::limit($this->toPlainText($html), max(1, $limit), '…');
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer !== null) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Drop)
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->allowMediaSchemes([])
            ->withMaxInputLength(200000);

        foreach (['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'h2', 'h3', 'hr'] as $element) {
            $config = $config->allowElement($element);
        }

        $config = $config
            ->allowElement('a', ['href'])
            ->forceAttribute('a', 'rel', 'nofollow ugc noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank')
            ->allowElement('span', ['data-type', 'data-id', 'data-label', 'data-char']);

        foreach (self::BLOCKED_ELEMENTS as $element) {
            $config = $config->blockElement($element);
        }

        foreach (self::DROPPED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
