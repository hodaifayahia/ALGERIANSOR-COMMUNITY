<?php

use App\Support\PublicSite\SafeMarkdown;

/*
 * SafeMarkdown (contract P3-N): the only way Markdown reaches a page; raw HTML and unsafe links are removed.
 */

it('renders limited Markdown', function (): void {
    expect(SafeMarkdown::render('**Bold** and [a link](https://a.test)'))
        ->toContain('<strong>Bold</strong>')
        ->toContain('<a href="https://a.test">a link</a>');
});

it('strips raw HTML', function (): void {
    $html = (string) SafeMarkdown::render('Hello <script>alert(1)</script> <img src=x onerror=alert(1)>');

    expect($html)->not->toContain('<script')
        ->not->toContain('<img')
        ->not->toContain('onerror');
});

it('removes unsafe links', function (string $markdown): void {
    $html = strtolower((string) SafeMarkdown::render($markdown));

    expect($html)->not->toContain('href="javascript:')
        ->not->toContain('href="data:');
})->with([
    '[click](javascript:alert(1))',
    '[click](JAVASCRIPT:alert(1))',
    '[click](data:text/html;base64,PHNjcmlwdD4=)',
    '<javascript:alert(1)>',
]);

it('renders Markdown images as their alternative text, so no image loads from another host', function (string $markdown): void {
    $html = (string) SafeMarkdown::render($markdown);

    expect($html)->not->toContain('<img')
        ->not->toContain('example')
        ->toContain('Oasis at dusk');
})->with([
    'inline https' => ['See ![Oasis at dusk](https://tracker.example/p.gif)'],
    'inline http with a title' => ['See ![Oasis at dusk](http://tracker.example/p.gif "Pixel")'],
    'reference https' => ["See ![Oasis at dusk][pic]\n\n[pic]: https://cdn.example/pic.png"],
    'collapsed reference http' => ["See ![Oasis at dusk][]\n\n[Oasis at dusk]: http://cdn.example/pic.png"],
]);

it('keeps the link around an image and drops only the image', function (): void {
    expect(SafeMarkdown::render('[![Badge](https://img.example/badge.svg)](https://a.test)'))
        ->toBe('<p><a href="https://a.test">Badge</a></p>');
});

it('renders an image without alternative text as nothing', function (): void {
    expect((string) SafeMarkdown::render('Before ![](https://tracker.example/p.gif) after'))
        ->not->toContain('<img')
        ->not->toContain('tracker.example')
        ->toContain('Before')
        ->toContain('after');
});

it('returns null for empty input', function (?string $markdown): void {
    expect(SafeMarkdown::render($markdown))->toBeNull();
})->with([null, '', '   ']);
