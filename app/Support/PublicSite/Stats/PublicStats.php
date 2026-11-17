<?php

namespace App\Support\PublicSite\Stats;

use App\Enums\PublicMetric;

/**
 * Platform-wide public statistics (contract §6). Implementations compute inside runUnrestricted (rule R1) and cache
 * the snapshot; later modules register metric providers with extend().
 */
interface PublicStats
{
    public function snapshot(): StatsSnapshot;

    public function refresh(): StatsSnapshot;

    /**
     * @param  class-string<MetricProvider>  $provider
     */
    public function extend(PublicMetric $metric, string $provider): void;
}
