<?php

namespace App\Support\Incubator;

use RuntimeException;

/**
 * A business refusal of the MFI services, with a translated message shown to the member (Phase 7 contract §6).
 */
final class IncubatorException extends RuntimeException {}
