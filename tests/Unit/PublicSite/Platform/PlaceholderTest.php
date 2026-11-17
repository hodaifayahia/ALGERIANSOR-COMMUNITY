<?php

use App\Support\PublicSite\Placeholder;

/*
 * Placeholder (contract P3-E): detection and recursive stripping of `[TO FILL: …]` values.
 */

it('finds the token in strings and nested arrays', function (): void {
    expect(Placeholder::contains('[TO FILL: mission]'))->toBeTrue()
        ->and(Placeholder::contains(['items' => [['title' => ['ar' => 'x', 'fr' => '[TO FILL: y]']]]]))->toBeTrue()
        ->and(Placeholder::contains(['ar' => 'filled']))->toBeFalse()
        ->and(Placeholder::contains(null))->toBeFalse()
        ->and(Placeholder::contains(2026))->toBeFalse();
});

it('replaces every string holding the token by null and keeps the rest', function (): void {
    expect(Placeholder::strip([
        'name' => ['ar' => 'اسم', 'fr' => '[TO FILL: nom]'],
        'year' => 2026,
        'list' => ['[TO FILL: a]', 'b'],
    ]))->toBe([
        'name' => ['ar' => 'اسم', 'fr' => null],
        'year' => 2026,
        'list' => [null, 'b'],
    ]);
});
