<?php

namespace App\Models\Contracts;

/**
 * Marker for platform-level, national-only data: never institution-scoped, activity entries carry no institution
 * (Phase 3 contract ADR P3-L, Phase 2 D10). Public-site models (pages, sections, FAQ, testimonials, contact
 * messages, newsletter subscribers…) implement it.
 */
interface PlatformLevel
{
    //
}
