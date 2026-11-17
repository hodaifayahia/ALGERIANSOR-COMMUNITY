<?php

namespace App\Support\Projects;

use RuntimeException;

/**
 * A business refusal of the SRFP services, with a translated message shown to the member (Phase 7 contract §6).
 */
final class ProjectsException extends RuntimeException {}
