<?php

namespace App\Support\PublicSite\Tracking;

use Illuminate\Http\Request;

/**
 * Chooses the hero variant (`a` or `b`) of a home page view (contract §7.4).
 */
interface HeroVariantResolver
{
    public function resolve(Request $request): string;
}
