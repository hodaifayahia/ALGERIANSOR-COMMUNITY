<?php

namespace App\Support\PublicSite\Stats;

/**
 * Live value of one public metric, registered by the module that owns the data (PublicStats::extend()).
 */
interface MetricProvider
{
    public function value(): ?int;
}
