<?php

use App\Support\Alumni\GraduationYear;
use Illuminate\Support\Carbon;

/*
 * Graduation years offered and accepted (App\Support\Alumni\GraduationYear).
 */

it('defaults to the current year from June on and to the previous year before', function (string $date, int $expected): void {
    $this->travelTo(Carbon::parse($date, 'Africa/Algiers'));

    expect(GraduationYear::default())->toBe($expected);
})->with([
    'January' => ['2026-01-15 10:00', 2025],
    'last day of May' => ['2026-05-31 23:00', 2025],
    'first day of June' => ['2026-06-01 08:00', 2026],
    'November' => ['2026-11-16 10:00', 2026],
]);

it('offers the default year and the ten years before it, newest first', function (): void {
    $this->travelTo(Carbon::parse('2026-11-16 10:00', 'Africa/Algiers'));

    $options = GraduationYear::options();

    expect(array_keys($options))->toBe(range(2026, 2016))
        ->and($options[2026])->toBe('2026');
});

it('accepts years between the configured earliest year and next year', function (): void {
    $this->travelTo(Carbon::parse('2026-11-16 10:00', 'Africa/Algiers'));
    config(['asr.alumni.earliest_graduation_year' => 1990]);

    expect(GraduationYear::earliest())->toBe(1990)
        ->and(GraduationYear::latest())->toBe(2027)
        ->and(GraduationYear::isAllowed(1990))->toBeTrue()
        ->and(GraduationYear::isAllowed(2027))->toBeTrue()
        ->and(GraduationYear::isAllowed(1989))->toBeFalse()
        ->and(GraduationYear::isAllowed(2028))->toBeFalse();
});
