<?php

use App\Support\PublicSite\SafeUrl;

/*
 * SafeUrl (contract P3-N, §3.1): only site-relative paths, anchors and absolute http(s) URLs survive.
 */

it('keeps safe links', function (string $url): void {
    expect(SafeUrl::from($url))->toBe($url);
})->with([
    '/x',
    '/for-partners#apply',
    '#y',
    'https://a.test',
    'http://a.test/path?q=1#top',
    'HTTPS://A.TEST/x',
]);

it('refuses scriptable, protocol-relative and malformed links', function (?string $url): void {
    expect(SafeUrl::from($url))->toBeNull();
})->with([
    'javascript' => ['javascript:alert(1)'],
    'mixed-case javascript' => ['JaVaScRiPt:alert(1)'],
    'data' => ['data:text/html;base64,PHNjcmlwdD4='],
    'vbscript' => ['vbscript:msgbox(1)'],
    'protocol-relative' => ['//evil.test'],
    'control character' => ["\x01/x"],
    'embedded tab' => ["java\tscript:alert(1)"],
    'backslash host' => ['/\\evil.test'],
    'scheme without slashes' => ['http:evil.test'],
    'mailto' => ['mailto:a@b.test'],
    'relative without slash' => ['about'],
    'empty' => [''],
    'null' => [null],
]);

it('extracts the id of YouTube URLs only', function (string $url, ?string $id): void {
    expect(SafeUrl::youtubeId($url))->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://m.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null],
    ['https://vimeo.com/123', null],
    ['https://www.youtube.com/watch?v=short', null],
    ['javascript:alert(1)', null],
]);
