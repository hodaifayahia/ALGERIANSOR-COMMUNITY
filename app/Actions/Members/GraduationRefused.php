<?php

namespace App\Actions\Members;

use RuntimeException;

/**
 * Thrown by GraduateMember and RevertGraduation when the member is not eligible (the message is translated).
 */
class GraduationRefused extends RuntimeException
{
    public static function notAStudent(): self
    {
        return new self(__('alumni.refused.not_student'));
    }

    public static function deleted(): self
    {
        return new self(__('alumni.refused.deleted'));
    }

    public static function yearOutOfRange(int $earliest, int $latest): self
    {
        return new self(__('alumni.refused.year_out_of_range', ['earliest' => $earliest, 'latest' => $latest]));
    }

    public static function notAlumni(): self
    {
        return new self(__('alumni.refused.not_alumni'));
    }
}
