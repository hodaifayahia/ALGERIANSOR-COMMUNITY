<?php

namespace App\Support\Alumni;

/**
 * Graduation years offered and accepted when an administrator records a graduation (ADR-045).
 *
 * The academic year of Algerian universities ends in June, so the default class is the current year from June on
 * and the previous year before. Any year between `asr.alumni.earliest_graduation_year` and next year is accepted;
 * the admin forms offer the default year and the ten years before it.
 */
final class GraduationYear
{
    /**
     * Number of earlier years offered below the default one.
     */
    public const int OFFERED_EARLIER_YEARS = 10;

    /**
     * First month of the year in which the current academic year's class is the default.
     */
    public const int CLASS_COMPLETES_IN_MONTH = 6;

    public static function default(): int
    {
        $today = now();

        return $today->month >= self::CLASS_COMPLETES_IN_MONTH ? $today->year : $today->year - 1;
    }

    /**
     * The years offered in the graduation forms, newest first (value and label are the year).
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];

        for ($year = self::default(); $year >= self::default() - self::OFFERED_EARLIER_YEARS; $year--) {
            $options[$year] = (string) $year;
        }

        return $options;
    }

    public static function earliest(): int
    {
        return (int) config('asr.alumni.earliest_graduation_year', 1970);
    }

    /**
     * Next year: a class may be recorded before its last academic year ends.
     */
    public static function latest(): int
    {
        return now()->year + 1;
    }

    public static function isAllowed(int $year): bool
    {
        return $year >= self::earliest() && $year <= self::latest();
    }
}
